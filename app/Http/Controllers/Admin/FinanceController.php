<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\AccountingPeriodClosedException;
use App\Http\Controllers\Controller;
use App\Models\AgentAdvance;
use App\Models\AgentAdvanceApplication;
use App\Models\CreditNote;
use App\Models\DeliveryItem;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\JournalEntry;
use App\Models\LedgerEntry;
use App\Models\Order;
use App\Models\SalesMasterOption;
use App\Models\Receipt;
use App\Services\Accounting\AccountingService;
use App\Services\Accounting\InventoryAccountingService;
use App\Services\Accounting\PaymentInstrumentService;
use App\Services\Accounting\ProductLedgerResolver;
use App\Support\Documents\CompanyDocumentContext;
use App\Support\Documents\DocumentDataFactory;
use App\Support\Documents\DocumentNumbers;
use App\Support\Sales\OrderTotals;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class FinanceController extends Controller
{
    public function __construct(
        protected AccountingService $accounting,
        protected InventoryAccountingService $inventoryAccounting,
        protected ProductLedgerResolver $productLedgers,
        protected PaymentInstrumentService $paymentInstruments
    ) {}

    public function index()
    {
        $invoices = Invoice::with(['order.agent', 'receipts', 'creditNotes', 'advanceApplications'])
            ->latest('issued_at')
            ->latest('id')
            ->paginate(20);

        $totals = DB::table('invoices')
            ->selectRaw('COUNT(*) as invoice_count')
            ->selectRaw('COALESCE(SUM(net_total + vat_amount), 0) as gross_total')
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 0 ELSE 1 END), 0) as open_count', ['paid'])
            ->first();
        $collected = (float) DB::table('receipts')->sum('amount')
            + (float) DB::table('agent_advance_applications')->sum('amount');
        $credits = (float) DB::table('credit_notes')->sum('amount');
        $cash = (float) DB::table('invoices')->sum(DB::raw('net_total + vat_amount - withholding'));

        $summary = [
            'count' => (int) $totals->invoice_count,
            'open' => (int) $totals->open_count,
            'gross' => (float) $totals->gross_total,
            'collected' => $collected,
            'outstanding' => max(0, $cash - $collected - $credits),
        ];

        return view('admin.finance.index', compact('invoices', 'summary'));
    }

    public function show(Invoice $invoice)
    {
        $this->loadInvoiceDocument($invoice);

        $defaultInstrument = $this->paymentInstruments->defaultInstrument();

        return view('admin.finance.show', [
            'invoice' => $invoice,
            'company' => CompanyDocumentContext::make(),
            'payload' => DocumentDataFactory::build('invoice', $invoice),
            'paymentCategories' => $this->paymentInstruments->categoriesForDepositSelect(),
            'defaultPaymentInstrumentId' => $defaultInstrument?->id,
        ]);
    }

    public function updateWithholding(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'withholding' => 'required|numeric|min:0',
        ]);

        $grossTotal = $invoice->net_total + $invoice->vat_amount;
        if ($data['withholding'] > $grossTotal) {
            return back()->withErrors([
                'withholding' => 'Withholding cannot exceed invoice total (net + VAT).',
            ]);
        }

        DB::transaction(function () use ($invoice, $data) {
            $previousWithholding = (float) $invoice->withholding;
            $invoice->withholding = round((float) $data['withholding'], 2);
            $invoice->save();

            try {
                $this->recordWithholdingLedgerAdjustment(
                    $invoice,
                    $invoice->withholding - $previousWithholding,
                    'Withholding adjustment on '.$invoice->number
                );
            } catch (AccountingPeriodClosedException $e) {
                throw $e;
            }

            $invoice->recalculateStatus();
        });

        return redirect()->route('admin.finance.show', $invoice)->with('status', 'Withholding updated.');
    }

    public function createFromOrder(Order $order)
    {
        if ($order->status === 'draft') {
            abort(400, 'Confirm the order before creating an invoice.');
        }

        $existingInvoice = Invoice::where('order_id', $order->id)->first();
        if ($existingInvoice) {
            return redirect()
                ->route('admin.finance.show', $existingInvoice)
                ->with('status', 'Invoice already exists for this order.');
        }

        $invoice = $this->ensureInvoiceForOrder($order);

        if (! $invoice) {
            return redirect()
                ->route('admin.orders.show', $order)
                ->with('status', 'This order type does not create a sales invoice automatically.');
        }

        return redirect()->route('admin.finance.index')->with('status', 'Invoice created from order.');
    }

    public function ensureInvoiceForOrder(Order $order): ?Invoice
    {
        if ($order->status === 'draft') {
            return null;
        }

        $existingInvoice = Invoice::where('order_id', $order->id)->first();
        if ($existingInvoice) {
            return $existingInvoice;
        }

        if (! $this->orderRequiresInvoice($order)) {
            return null;
        }

        $relations = ['items.product.taxClass', 'agent'];
        if (Schema::hasTable('deliveries') && Schema::hasTable('delivery_items')) {
            $relations[] = 'delivery.items';
        }
        $order->loadMissing($relations);

        $deliveryItems = (Schema::hasTable('deliveries') && Schema::hasTable('delivery_items') && $order->delivery)
            ? DeliveryItem::summarizeForOrderItems($order->delivery->items)
            : collect();

        $prepared = [];
        $invoiceLines = [];

        foreach ($order->items as $item) {
            $quantity = (float) $item->quantity;
            $deliveryItem = $deliveryItems->get($item->id);

            if ($deliveryItem) {
                $quantity = (float) $deliveryItem['realized_quantity'];
            }

            if ($quantity <= 0) {
                continue;
            }

            $lineTotal = round($quantity * (float) $item->unit_price, 2);
            $prepared[] = [
                'product_id' => $item->product_id,
                'description' => $item->product?->name ?? 'Order item',
                'quantity' => (int) round($quantity),
                'unit_price' => $item->unit_price,
                'gross' => $lineTotal,
                'rate' => (float) (optional($item->product->taxClass)->rate ?? 0),
            ];
        }

        $totals = OrderTotals::calculate(
            array_map(fn (array $line) => ['gross' => $line['gross'], 'rate' => $line['rate']], $prepared),
            (float) ($order->discount_amount ?? 0),
            (float) ($order->shipping_amount ?? 0)
        );

        foreach ($prepared as $index => $line) {
            $invoiceLines[] = [
                'product_id' => $line['product_id'],
                'description' => $line['description'],
                'quantity' => $line['quantity'],
                'unit_price' => $line['unit_price'],
                'line_total' => $totals['nets'][$index] ?? $line['gross'],
            ];
        }

        $netTotal = round($totals['subtotal'] - $totals['discount'] + $totals['shipping'], 2);
        $vatAmount = $totals['vat'];

        if ($netTotal <= 0 || empty($invoiceLines)) {
            return null;
        }

        $invoiceData = [
            'order_id' => $order->id,
            'issued_at' => Carbon::today(),
            'due_at' => Carbon::today()->addDays(7),
            'net_total' => round($netTotal, 2),
            'vat_amount' => round($vatAmount, 2),
            'withholding' => 0,
            'status' => 'issued',
        ];

        $agent = $order->agent;
        if ($agent && $agent->withholding_rate > 0) {
            $grossTotal = $invoiceData['net_total'] + $invoiceData['vat_amount'];
            $invoiceData['withholding'] = round($grossTotal * ((float) $agent->withholding_rate / 100), 2);
        }

        $invoice = null;

        DB::transaction(function () use ($invoiceData, $order, $invoiceLines, $totals, &$invoice) {
            $invoice = Invoice::create(array_merge($invoiceData, [
                'number' => 'INV-TMP-'.Str::uuid(),
            ]));

            $invoice->update([
                'number' => DocumentNumbers::nextInvoice($invoice->issued_at ?? now(), $invoice->id),
            ]);

            foreach ($invoiceLines as $line) {
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'product_id' => $line['product_id'],
                    'description' => $line['description'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'line_total' => $line['line_total'],
                ]);
            }

            $invoiceDescription = 'Invoice '.$invoice->number;
            $entryDate = Carbon::parse($invoice->issued_at);
            $invoice->load(['items.product.materialCategory']);

            $lines = [
                ['account_key' => 'trade_debtors', 'debit' => $invoice->net_total + $invoice->vat_amount, 'credit' => 0],
            ];

            $income = $this->groupedIncomeLines($invoice);
            $goodsNet = round($totals['subtotal'] - $totals['discount'], 2);
            if ($totals['shipping'] > 0 && abs(round(array_sum($income), 2) - $goodsNet) < 0.02) {
                $incomeKey = array_key_first($income) ?: 'product_sales';
                $income[$incomeKey] = round(($income[$incomeKey] ?? 0) + $totals['shipping'], 2);
            }

            foreach ($income as $accountKey => $amount) {
                if ($amount <= 0) {
                    continue;
                }
                $lines[] = ['account_key' => $accountKey, 'debit' => 0, 'credit' => $amount];
            }

            if ((float) $invoice->vat_amount > 0) {
                $lines[] = ['account_key' => 'vat_payable', 'debit' => 0, 'credit' => $invoice->vat_amount, 'description' => 'VAT on '.$invoice->number];
            }

            $this->accounting->post('sales_invoice', $entryDate, $lines, [
                'description' => $invoiceDescription,
                'order_id' => $order->id,
                'invoice_id' => $invoice->id,
                'source_type' => Invoice::class,
                'source_id' => $invoice->id,
            ]);

            $this->recordWithholdingLedgerAdjustment(
                $invoice,
                (float) $invoice->withholding,
                'Withholding on '.$invoice->number
            );

            $this->applyAvailableAgentAdvances($invoice);
            $invoice->recalculateStatus();
            $this->inventoryAccounting->postInvoiceCogs($invoice->fresh(['items.product']));
        });

        return $invoice?->fresh();
    }

    public function storeReceipt(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'nullable|string|max:50',
            'payment_instrument_id' => [
                'nullable',
                Rule::exists('payment_instruments', 'id')->where(fn ($q) => $q->where('is_active', true)),
            ],
            'received_at' => 'nullable|date',
            'notes' => 'nullable|string|max:255',
        ]);

        if ((float) $data['amount'] > (float) $invoice->outstanding) {
            return back()->withErrors([
                'amount' => 'Receipt amount exceeds the remaining outstanding amount for this invoice.',
            ])->withInput();
        }

        [$instrumentId, $accountKey, $depositKey] = $this->paymentInstruments->resolveDeposit(
            isset($data['payment_instrument_id']) ? (int) $data['payment_instrument_id'] : null
        );

        $receipt = null;

        DB::transaction(function () use ($invoice, $data, $instrumentId, $accountKey, $depositKey, &$receipt) {
            $receipt = Receipt::create([
                'invoice_id' => $invoice->id,
                'amount' => $data['amount'],
                'payment_method' => $data['payment_method'] ?? null,
                'payment_account_key' => $accountKey,
                'payment_instrument_id' => $instrumentId,
                'received_at' => $data['received_at'] ?? Carbon::today(),
                'notes' => $data['notes'] ?? null,
            ]);

            $description = $this->receiptLedgerDescription($receipt, $invoice);

            $this->accounting->post(
                'customer_receipt',
                Carbon::parse($receipt->received_at),
                [
                    ['account_key' => $depositKey, 'debit' => $receipt->amount, 'credit' => 0],
                    ['account_key' => 'trade_debtors', 'debit' => 0, 'credit' => $receipt->amount],
                ],
                [
                    'description' => $description,
                    'order_id' => $invoice->order_id,
                    'invoice_id' => $invoice->id,
                    'source_type' => Receipt::class,
                    'source_id' => $receipt->id,
                ]
            );

            $invoice->recalculateStatus();
        });

        return redirect()->route('admin.finance.show', $invoice)->with('status', 'Receipt recorded.');
    }

    public function destroyReceipt(Receipt $receipt)
    {
        $invoice = $receipt->invoice;
        $message = $receipt->reconciled
            ? 'Reconciled receipts cannot be deleted. Preserve the audit trail and record an adjusting entry instead.'
            : 'Posted receipts cannot be deleted. Preserve the audit trail and record an adjusting entry instead.';

        return $invoice
            ? redirect()->route('admin.finance.show', $invoice)->withErrors(['receipt' => $message])
            : back()->withErrors(['receipt' => $message]);
    }

    public function showCreditNoteForm(Invoice $invoice)
    {
        $invoice->load(['order.agent', 'receipts', 'creditNotes', 'advanceApplications']);

        $grossTotal = (float) $invoice->net_total + (float) $invoice->vat_amount;
        $cashTotal = $grossTotal - (float) $invoice->withholding;
        $remainingCredit = max(
            0,
            $cashTotal
            - (float) $invoice->receipts_total
            - (float) $invoice->advances_applied_total
            - (float) $invoice->credits_total
        );

        return view('admin.finance.credit_note', compact('invoice', 'remainingCredit'));
    }

    public function storeCreditNote(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'reason' => 'nullable|string',
        ]);
        // Maximum credit cannot exceed the remaining receivable after
        // withholding, receipts, and applied advances.
        $grossTotal = $invoice->net_total + $invoice->vat_amount;
        $cashTotal = $grossTotal - $invoice->withholding;
        $maxCredit = max(0, $cashTotal - $invoice->receipts_total - $invoice->advances_applied_total);
        $alreadyCredited = CreditNote::where('invoice_id', $invoice->id)->sum('amount');
        $remainingCredit = max(0, $maxCredit - $alreadyCredited);

        if ($data['amount'] > $remainingCredit) {
            return back()->withErrors([
                'amount' => 'Credit amount exceeds remaining invoice value. Remaining credit allowed: '
                    .number_format($remainingCredit, 2).'.',
            ])->withInput();
        }

        $credit = null;
        $creditBreakdown = $invoice->creditBreakdown((float) $data['amount']);

        DB::transaction(function () use ($invoice, $data, $creditBreakdown, &$credit) {
            $credit = CreditNote::create([
                'invoice_id' => $invoice->id,
                'order_id' => $invoice->order_id,
                'number' => 'CN-TMP-'.Str::uuid(),
                'issued_at' => Carbon::today(),
                'amount' => $data['amount'],
                'reason' => $data['reason'] ?? null,
            ]);

            $credit->update([
                'number' => $this->formatCreditNoteNumber($credit->id),
            ]);

            $lines = [
                ['account_key' => 'sales_returns', 'debit' => $creditBreakdown['net'], 'credit' => 0],
            ];

            if ($creditBreakdown['vat'] > 0) {
                $lines[] = ['account_key' => 'vat_payable', 'debit' => $creditBreakdown['vat'], 'credit' => 0, 'description' => 'VAT reversal on '.$credit->number];
            }

            $lines[] = ['account_key' => 'trade_debtors', 'debit' => 0, 'credit' => $credit->amount];

            $this->accounting->post(
                'credit_note',
                Carbon::parse($credit->issued_at),
                $lines,
                [
                    'description' => 'Credit note '.$credit->number,
                    'order_id' => $invoice->order_id,
                    'invoice_id' => $invoice->id,
                    'source_type' => CreditNote::class,
                    'source_id' => $credit->id,
                ]
            );

            $invoice->recalculateStatus();
        });

        return redirect()->route('admin.finance.show', $invoice)->with('status', 'Credit note created.');
    }

    public function destroyCreditNote(CreditNote $creditNote)
    {
        $invoice = $creditNote->invoice;
        $message = 'Posted credit notes cannot be deleted. Preserve the audit trail and issue an offsetting adjustment instead.';

        return $invoice
            ? redirect()->route('admin.finance.show', $invoice)->withErrors(['creditNote' => $message])
            : back()->withErrors(['creditNote' => $message]);
    }

    public function downloadPdf(Invoice $invoice)
    {
        $pdf = \App\Support\PdfDocumentBuilder::loadView('documents.layouts.pdf', [
            'payload' => \App\Support\Documents\DocumentDataFactory::build('invoice', $invoice),
            'company' => \App\Support\Documents\CompanyDocumentContext::make(),
        ])->setPaper('a4');

        return $pdf->download('invoice-'.$invoice->number.'.pdf');
    }

    protected function loadInvoiceDocument(Invoice $invoice): void
    {
        $relations = [
            'order.agent',
            'order.client',
            'items.product',
            'receipts.paymentInstrument.account',
            'creditNotes',
        ];

        if (Schema::hasTable('agent_advance_applications')) {
            $relations[] = 'advanceApplications';
        }

        $invoice->load($relations);
    }

    public function destroy(Invoice $invoice)
    {
        if ($invoice->status !== 'draft' || LedgerEntry::where('invoice_id', $invoice->id)->exists()) {
            return redirect()->route('admin.finance.index')
                ->withErrors(['invoice' => 'Issued invoices cannot be deleted. Preserve the audit trail and adjust them through controlled finance entries instead.']);
        }

        if ($invoice->receipts()->exists() || $invoice->creditNotes()->exists()) {
            return redirect()->route('admin.finance.index')
                ->withErrors(['invoice' => 'Invoice has receipts or credit notes and cannot be deleted.']);
        }

        DB::transaction(function () use ($invoice) {
            JournalEntry::where('invoice_id', $invoice->id)->each(function (JournalEntry $journal) {
                LedgerEntry::where('journal_entry_id', $journal->id)->delete();
                $journal->lines()->delete();
                $journal->delete();
            });

            LedgerEntry::where('invoice_id', $invoice->id)->delete();
            $invoice->items()->delete();
            $invoice->delete();
        });

        return redirect()->route('admin.finance.index')->with('status', 'Invoice deleted.');
    }

    protected function formatCreditNoteNumber(int $creditNoteId): string
    {
        return 'CN-'.str_pad((string) $creditNoteId, 6, '0', STR_PAD_LEFT);
    }

    protected function receiptLedgerDescription(Receipt $receipt, Invoice $invoice): string
    {
        return 'Receipt #'.$receipt->id.' for '.$invoice->number;
    }

    protected function deleteReceiptLedgerEntries(Invoice $invoice, Receipt $receipt): void
    {
        $exactDescription = $this->receiptLedgerDescription($receipt, $invoice);

        $exactEntries = LedgerEntry::where('invoice_id', $invoice->id)
            ->where('description', $exactDescription)
            ->get();

        if ($exactEntries->isNotEmpty()) {
            LedgerEntry::whereKey($exactEntries->pluck('id'))->delete();

            return;
        }

        $legacyEntries = LedgerEntry::where('invoice_id', $invoice->id)
            ->where('description', 'Receipt for '.$invoice->number)
            ->where(function ($query) use ($receipt) {
                $query->where('debit', $receipt->amount)
                    ->orWhere('credit', $receipt->amount);
            })
            ->get();

        $isSafeLegacyPair = $legacyEntries->count() === 2
            && $legacyEntries->contains(fn (LedgerEntry $entry) => $entry->account === 'Bank' && (float) $entry->debit === (float) $receipt->amount)
            && $legacyEntries->contains(fn (LedgerEntry $entry) => $entry->account === 'Accounts Receivable' && (float) $entry->credit === (float) $receipt->amount);

        if ($isSafeLegacyPair) {
            LedgerEntry::whereKey($legacyEntries->pluck('id'))->delete();
        }
    }

    protected function orderRequiresInvoice(Order $order): bool
    {
        $type = SalesMasterOption::findCode(SalesMasterOption::ORDER_TYPE, $order->order_type);

        if (! $type) {
            return in_array($order->order_type, ['regular', 'bulk'], true);
        }

        return $type->billable && ! $type->counts_as_return;
    }

    protected function applyAvailableAgentAdvances(Invoice $invoice): void
    {
        $invoice->loadMissing('order.agent');
        $agent = $invoice->order?->agent;

        if (! $agent) {
            return;
        }

        $remainingOutstanding = (float) $invoice->cash_total;
        if ($remainingOutstanding <= 0) {
            return;
        }

        $advances = AgentAdvance::where('agent_id', $agent->id)
            ->whereIn('status', ['open', 'partial'])
            ->whereDate('advanced_at', '<=', $invoice->issued_at->toDateString())
            ->orderBy('advanced_at')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($advances as $advance) {
            if ($remainingOutstanding <= 0) {
                break;
            }

            $availableAmount = $advance->available_amount;
            if ($availableAmount <= 0) {
                continue;
            }

            $applyAmount = min($availableAmount, $remainingOutstanding);

            $application = AgentAdvanceApplication::create([
                'agent_advance_id' => $advance->id,
                'invoice_id' => $invoice->id,
                'amount' => $applyAmount,
                'applied_at' => Carbon::today(),
            ]);

            $advance->applied_amount = round((float) $advance->applied_amount + $applyAmount, 2);
            $advance->status = $advance->available_amount <= 0
                ? 'applied'
                : 'partial';
            $advance->save();

            $description = 'Advance applied from '.$agent->name.' to '.$invoice->number;

            $this->accounting->post(
                'agent_advance_application',
                Carbon::parse($invoice->issued_at),
                [
                    ['account_key' => 'agent_advances', 'debit' => $applyAmount, 'credit' => 0],
                    ['account_key' => 'trade_debtors', 'debit' => 0, 'credit' => $applyAmount],
                ],
                [
                    'description' => $description,
                    'order_id' => $invoice->order_id,
                    'invoice_id' => $invoice->id,
                    'source_type' => AgentAdvanceApplication::class,
                    'source_id' => $application->id,
                ]
            );

            $remainingOutstanding -= $applyAmount;
        }
    }

    protected function recordWithholdingLedgerAdjustment(Invoice $invoice, float $delta, string $description): void
    {
        $delta = round($delta, 2);

        if (abs($delta) <= 0.00001) {
            return;
        }

        if ($delta > 0) {
            $this->accounting->post(
                'withholding_adjustment',
                Carbon::parse($invoice->issued_at),
                [
                    ['account_key' => 'wht_receivable', 'debit' => $delta, 'credit' => 0],
                    ['account_key' => 'trade_debtors', 'debit' => 0, 'credit' => $delta],
                ],
                [
                    'description' => $description,
                    'order_id' => $invoice->order_id,
                    'invoice_id' => $invoice->id,
                    'source_type' => Invoice::class,
                    'source_id' => $invoice->id,
                ]
            );

            return;
        }

        $amount = abs($delta);

        $this->accounting->post(
            'withholding_adjustment',
            Carbon::parse($invoice->issued_at),
            [
                ['account_key' => 'trade_debtors', 'debit' => $amount, 'credit' => 0],
                ['account_key' => 'wht_receivable', 'debit' => 0, 'credit' => $amount],
            ],
            [
                'description' => $description,
                'order_id' => $invoice->order_id,
                'invoice_id' => $invoice->id,
                'source_type' => Invoice::class,
                'source_id' => $invoice->id,
            ]
        );
    }

    public function exportJson(Invoice $invoice)
    {
        $invoice->load(['order.agent', 'items.product', 'receipts', 'creditNotes', 'advanceApplications']);

        return response()->json([
            'invoice' => $invoice,
            'outstanding' => $invoice->outstanding,
            'gross_total' => $invoice->gross_total,
            'cash_total' => $invoice->cash_total,
        ]);
    }

    public function exportEInvoice(Invoice $invoice)
    {
        $invoice->load(['order.agent', 'items.product.taxClass']);

        return response()->json([
            'format' => 'saf-einvoice-v1',
            'issuer' => [
                'name' => config('app.name', 'Saf ERP'),
                'currency' => config('app.currency', 'BDT'),
            ],
            'buyer' => [
                'name' => $invoice->order?->agent?->name,
                'reference' => $invoice->order?->agent?->special_code ?? $invoice->order?->agent?->location_code,
            ],
            'invoice' => [
                'number' => $invoice->number,
                'issued_at' => $invoice->issued_at?->toDateString(),
                'due_at' => $invoice->due_at?->toDateString(),
                'net_total' => (float) $invoice->net_total,
                'vat_amount' => (float) $invoice->vat_amount,
                'withholding' => (float) $invoice->withholding,
                'status' => $invoice->status,
            ],
            'lines' => $invoice->items->map(function (InvoiceItem $item) {
                return [
                    'description' => $item->description,
                    'sku' => $item->product?->sku,
                    'quantity' => (float) $item->quantity,
                    'unit_price' => (float) $item->unit_price,
                    'line_total' => (float) $item->line_total,
                    'tax_rate' => (float) ($item->product?->taxClass?->rate ?? 0),
                ];
            })->values(),
        ]);
    }

    /**
     * @return array<string, float>
     */
    protected function groupedIncomeLines(Invoice $invoice): array
    {
        $groups = [];

        foreach ($invoice->items as $item) {
            $key = $this->productLedgers->incomeAccountKey($item->product);
            $groups[$key] = round(($groups[$key] ?? 0) + (float) $item->line_total, 2);
        }

        if ($groups === []) {
            $groups['product_sales'] = round((float) $invoice->net_total, 2);
        }

        return $groups;
    }
}
