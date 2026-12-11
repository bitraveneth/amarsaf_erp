<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\AgentAdvance;
use App\Models\Client;
use App\Models\AgentCommissionRule;
use App\Models\AgentPriceList;
use App\Models\Delivery;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\SalesMasterOption;
use App\Models\StockEntry;
use App\Models\StockMovement;
use App\Services\Sales\SalesFulfillmentGuide;
use App\Services\Sales\SalesFulfillmentMetrics;
use App\Support\CommissionCalculator;
use App\Support\Sales\OrderTotals;
use App\Support\Documents\PickingListBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orderTypeFilter = $request->query('type', 'all');
        if (! in_array($orderTypeFilter, ['all', 'sales', 'return', 'agent', 'client'], true)) {
            $orderTypeFilter = 'all';
        }

        $filtered = Order::query()
            ->when($orderTypeFilter === 'sales', function ($query) {
                $query->whereNotIn('order_type', SalesMasterOption::returnCodes());
            })
            ->when($orderTypeFilter === 'return', function ($query) {
                $query->whereIn('order_type', SalesMasterOption::returnCodes());
            })
            ->when($orderTypeFilter === 'agent', function ($query) {
                $query->whereNotNull('agent_id');
            })
            ->when($orderTypeFilter === 'client', function ($query) {
                $query->whereNotNull('client_id');
            });

        $orderStats = [
            'count' => (clone $filtered)->count(),
            'revenue' => (float) (clone $filtered)->sum('total'),
            'commission' => (float) (clone $filtered)->sum('commission_total'),
            'open' => (clone $filtered)->whereNotIn('status', ['delivered', 'cancelled'])->count(),
        ];

        $orders = $filtered
            ->with(['agent', 'client', 'invoice.receipts', 'invoice.creditNotes', 'invoice.advanceApplications', 'deliveries'])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.orders.index', compact('orders', 'orderTypeFilter', 'orderStats'));
    }

    public function pickingOverview()
    {
        $orders = Order::with(['agent', 'client', 'items'])
            ->whereNotIn('order_type', SalesMasterOption::returnCodes())
            ->whereIn('status', ['confirmed', 'picked'])
            ->latest()
            ->paginate(10);

        return view('admin.orders.picking_overview', compact('orders'));
    }

    public function show(Order $order, SalesFulfillmentGuide $fulfillmentGuide)
    {
        $order->load([
            'agent',
            'client',
            'items.product.taxClass',
            'items.deliveryItems',
            'statusHistory',
            'deliveries.route',
            'deliveries.vehicle',
            'invoice',
        ]);

        $fulfillment = $fulfillmentGuide->forOrder($order, auth()->user());

        return view('admin.orders.show', compact('order', 'fulfillment'));
    }

    public function edit(Order $order)
    {
        $order->load(['agent', 'client', 'items.product']);

        return view('admin.orders.edit', compact('order'));
    }

    public function pickingList(Order $order, SalesFulfillmentGuide $fulfillmentGuide)
    {
        $order->load(['agent', 'client', 'items.product', 'delivery', 'deliveries']);
        $lines = PickingListBuilder::linesForOrder($order);
        $fulfillment = $fulfillmentGuide->forOrder($order, auth()->user());
        $metrics = SalesFulfillmentMetrics::summarize($order);

        return view('admin.orders.picking_list', compact('order', 'lines', 'fulfillment', 'metrics'));
    }

    public function create()
    {
        $agents = Agent::orderBy('name')->get();
        // Only sellable finished products should be available on the order form
        $products = Product::with('taxClass')->where(function ($q) {
            $q->whereNull('product_type')
                ->orWhere('product_type', 'finished');
        })
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        // Simple availability hint per product (sum of all available stock across warehouses)
        $availability = StockEntry::selectRaw('product_id, SUM(quantity) as total')
            ->where('status', 'available')
            ->groupBy('product_id')
            ->pluck('total', 'product_id');

        $priceLists = AgentPriceList::all()
            ->groupBy('agent_id')
            ->map(function ($rows) {
                return $rows->pluck('price', 'product_id');
            });

        return view('admin.orders.create', [
            'agents' => $agents,
            'clients' => Client::query()->where('is_active', true)->orderBy('name')->get(),
            'buyer' => request('buyer') === 'client' ? 'client' : 'agent',
            'selectedClientId' => request('client_id'),
            'products' => $products,
            'availability' => $availability,
            'priceLists' => $priceLists,
            'orderTypes' => SalesMasterOption::query()->kind(SalesMasterOption::ORDER_TYPE)->get(),
            'paymentMethods' => SalesMasterOption::query()->kind(SalesMasterOption::PAYMENT_METHOD)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'buyer_type' => 'required|in:agent,client',
            'agent_id' => 'nullable|required_if:buyer_type,agent|exists:agents,id',
            'client_id' => 'nullable|required_if:buyer_type,client|exists:clients,id',
            'order_type' => ['required', Rule::exists('sales_master_options', 'code')->where('kind', SalesMasterOption::ORDER_TYPE)],
            'agent_reference' => 'nullable|string|max:255',
            'delivery_date' => 'nullable|date',
            'delivery_contact_name' => 'nullable|string|max:255',
            'delivery_contact_phone' => 'nullable|string|max:50',
            'delivery_address' => 'nullable|string',
            'payment_mode' => ['nullable', Rule::exists('sales_master_options', 'code')->where('kind', SalesMasterOption::PAYMENT_METHOD)],
            'discount_amount' => 'nullable|numeric|min:0',
            'shipping_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        if (($data['order_type'] ?? null) === 'bulk' && empty($data['payment_mode'])) {
            $data['payment_mode'] = 'credit';
        }

        $order = DB::transaction(function () use ($data) {
            $calculator = app(CommissionCalculator::class);
            $isClient = $data['buyer_type'] === 'client';
            $client = $isClient ? Client::findOrFail($data['client_id']) : null;
            $order = Order::create([
                'agent_id' => $isClient ? null : $data['agent_id'],
                'client_id' => $isClient ? $client->id : null,
                'order_type' => $data['order_type'],
                'agent_reference' => $isClient ? null : ($data['agent_reference'] ?? null),
                'delivery_date' => $data['delivery_date'] ?? null,
                'delivery_contact_name' => filled($data['delivery_contact_name'] ?? null)
                    ? $data['delivery_contact_name']
                    : ($client?->contact_name ?: $client?->name),
                'delivery_contact_phone' => filled($data['delivery_contact_phone'] ?? null)
                    ? $data['delivery_contact_phone']
                    : $client?->phone,
                'delivery_address' => filled($data['delivery_address'] ?? null)
                    ? $data['delivery_address']
                    : $client?->addressLine(),
                'status' => 'confirmed',
                'total' => 0,
                'notes' => $data['notes'] ?? null,
                'payment_mode' => $data['payment_mode'] ?? null,
            ]);

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status' => $order->status,
                'changed_at' => now(),
            ]);

            $agentPrices = $isClient
                ? collect()
                : AgentPriceList::where('agent_id', $data['agent_id'])->pluck('price', 'product_id');
            $products = Product::with('taxClass')->whereIn('id', collect($data['items'])->pluck('product_id'))
                ->get()
                ->keyBy('id');
            $commissionRules = $isClient
                ? collect()
                : AgentCommissionRule::where('agent_id', $data['agent_id'])->get();

            $total = 0;
            $commissionTotal = 0;
            $quoteLines = [];

            foreach ($data['items'] as $item) {
                $productId = $item['product_id'];
                $quantity = $item['quantity'];
                $product = $products[$productId] ?? null;
                $typedPrice = (float) $item['unit_price'];
                if ($typedPrice <= 0) {
                    $typedPrice = $data['buyer_type'] === 'client'
                        ? (float) ($product?->mrp ?? 0)
                        : (float) ($agentPrices[$productId] ?? $product?->base_price ?? 0);
                }
                $unitPrice = $this->resolveUnitPrice(
                    $data['order_type'],
                    $this->acceptedUnitPrice($data['buyer_type'], $product, $typedPrice)
                );
                $lineTotal = $quantity * $unitPrice;
                $total += $lineTotal;
                $quoteLines[] = [
                    'gross' => round($lineTotal, 2),
                    'rate' => (float) (optional($product?->taxClass)->rate ?? 0),
                ];

                $sku = $product ? $product->sku : null;

                $lineCommission = $this->orderTypeSupportsCommission($data['order_type'])
                    ? $calculator->calculatePerOrderCommission($commissionRules, $sku, $data['order_type'], $lineTotal)
                    : 0.0;

                $commissionTotal += $lineCommission;
                $commissionRate = $lineTotal > 0 ? ($lineCommission / $lineTotal) * 100 : null;

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'order_type' => $data['order_type'],
                    'commission_rate' => $commissionRate,
                    'commission_amount' => $lineCommission,
                ]);

                if ($this->orderTypeRequiresReservation($data['order_type'])) {
                    $entries = StockEntry::where('product_id', $productId)
                        ->where('status', 'available')
                        ->orderBy('created_at')
                        ->lockForUpdate()
                        ->get();

                    $availableQty = (float) $entries->sum('quantity');
                    if ($availableQty < (float) $quantity) {
                        throw ValidationException::withMessages([
                            'items' => ['Insufficient available stock for product '.($product?->name ?? ('#'.$productId)).'.'],
                        ]);
                    }

                    $toReserve = $quantity;
                    foreach ($entries as $entry) {
                        if ($toReserve <= 0) {
                            break;
                        }

                        $reserved = min((float) $entry->quantity, (float) $toReserve);
                        $entry->quantity = (float) $entry->quantity - $reserved;
                        if ((float) $entry->quantity <= 0.0) {
                            $entry->status = 'reserved';
                        }
                        $entry->save();

                        StockMovement::recordFor(
                            $entry,
                            'reservation-out',
                            $reserved * -1,
                            'Reserved for order #'.$order->id,
                            $order->id
                        );

                        $reservedEntry = StockEntry::create([
                            'order_id' => $order->id,
                            'warehouse_id' => $entry->warehouse_id,
                            'warehouse_location_id' => $entry->warehouse_location_id,
                            'product_id' => $entry->product_id,
                            'batch_id' => $entry->batch_id,
                            'quantity' => $reserved,
                            'status' => 'reserved',
                        ]);

                        StockMovement::recordFor(
                            $reservedEntry,
                            'reservation-in',
                            $reserved,
                            'Reserved for order #'.$order->id,
                            $order->id
                        );
                        $toReserve -= $reserved;
                    }
                }
            }

            $quote = OrderTotals::calculate(
                $quoteLines,
                (float) ($data['discount_amount'] ?? 0),
                (float) ($data['shipping_amount'] ?? 0)
            );

            $this->enforceCreditLimit($order, (float) $quote['total'], $data['payment_mode'] ?? null);

            $order->update([
                'total' => $quote['total'],
                'discount_amount' => $quote['discount'],
                'shipping_amount' => $quote['shipping'],
                'vat_amount' => $quote['vat'],
                'commission_total' => $commissionTotal,
                'is_credit_used' => $this->usesCredit($data['payment_mode'] ?? null, $data['order_type']),
            ]);

            return $order;
        });

        app(FinanceController::class)->ensureInvoiceForOrder($order->fresh());

        return redirect()->route('admin.orders.index')->with('status', 'Order created.');
    }

    public function updateStatus(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => 'required|in:draft,confirmed,picked,packed,dispatched,delivered',
        ]);

        $newStatus = $data['status'];
        $oldStatus = $order->status;

        // Enforce simple forward-only workflow: draft -> confirmed -> packed -> dispatched -> delivered
        $workflow = ['draft', 'confirmed', 'picked', 'packed', 'dispatched', 'delivered'];
        $currentIndex = array_search($oldStatus, $workflow, true);
        $targetIndex = array_search($newStatus, $workflow, true);

        // Do not allow skipping more than one step forward or moving backwards
        if ($targetIndex === false || $currentIndex === false || $targetIndex > $currentIndex + 1 || $targetIndex < $currentIndex) {
            return redirect()->route('admin.orders.show', $order)
                ->with('error', 'Status change not allowed by workflow.');
        }

        // Once delivered, lock status
        if ($oldStatus === 'delivered' && $newStatus !== 'delivered') {
            return redirect()->route('admin.orders.show', $order)
                ->with('error', 'Delivered orders cannot change status.');
        }

        $order->update(['status' => $newStatus]);

        $order->load('items');

        if ($newStatus === 'picked') {
            SalesFulfillmentMetrics::applyFullPick($order);
        }

        if ($newStatus === 'packed') {
            SalesFulfillmentMetrics::applyFullPack($order);
        }

        OrderStatusHistory::create([
            'order_id' => $order->id,
            'status' => $order->status,
            'changed_at' => now(),
        ]);

        // Auto-create invoice when an order is marked as delivered and has no invoice yet
        if ($order->status === 'delivered') {
            app(FinanceController::class)->ensureInvoiceForOrder($order->fresh());
        }

        return redirect()->route('admin.orders.show', $order)->with('status', 'Order status updated.');
    }

    public function confirmPick(Request $request, Order $order)
    {
        if (($order->order_type ?? null) === 'return') {
            return back()->with('error', 'Return orders do not use warehouse picking.');
        }

        if ($order->status !== 'confirmed') {
            return back()->with('error', 'Only confirmed orders can be picked.');
        }

        $order->load('items');

        if ($request->has('items')) {
            $data = $request->validate([
                'items' => 'required|array|min:1',
                'items.*.id' => 'required|integer',
                'items.*.picked_quantity' => 'required|numeric|min:0',
            ]);

            $itemIds = $order->items->pluck('id')->all();

            foreach ($data['items'] as $row) {
                if (! in_array((int) $row['id'], $itemIds, true)) {
                    return back()->with('error', 'Invalid line item on picking confirmation.');
                }

                $item = $order->items->firstWhere('id', (int) $row['id']);
                $pickedQty = min((float) $row['picked_quantity'], (float) $item->quantity);
                $item->update(['picked_quantity' => $pickedQty]);
            }
        } else {
            SalesFulfillmentMetrics::applyFullPick($order);
        }

        $order->load('items');
        $summary = SalesFulfillmentMetrics::summarize($order);

        if ($summary['is_fully_picked']) {
            $order->update(['status' => 'picked']);
            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status' => 'picked',
                'changed_at' => now(),
            ]);

            return redirect()
                ->route('admin.orders.show', $order)
                ->with('status', 'Picking complete. Next: confirm packing.');
        }

        return redirect()
            ->route('admin.orders.picking-list', $order)
            ->with('status', 'Partial pick saved ('.number_format($summary['picked_percent'], 0).'% picked). Complete remaining quantities.');
    }

    public function update(Request $request, Order $order)
    {
        $data = $request->validate([
            'delivery_date' => 'nullable|date',
            'notes' => 'nullable|string',
            'agent_reference' => 'nullable|string|max:255',
            'delivery_contact_name' => 'nullable|string|max:255',
            'delivery_contact_phone' => 'nullable|string|max:50',
            'delivery_address' => 'nullable|string',
            'payment_mode' => ['nullable', Rule::exists('sales_master_options', 'code')->where('kind', SalesMasterOption::PAYMENT_METHOD)],
        ]);

        if (array_key_exists('payment_mode', $data)) {
            $data['is_credit_used'] = $this->usesCredit($data['payment_mode'], $order->order_type);
        }

        $order->update($data);

        return redirect()->route('admin.orders.index')->with('status', 'Order updated.');
    }

    public function destroy(Order $order)
    {
        $hasInvoice = Invoice::where('order_id', $order->id)->exists();

        if ($hasInvoice) {
            return redirect()->route('admin.orders.index')
                ->with('error', 'Order has an invoice and cannot be deleted. Use credit notes instead.');
        }

        DB::transaction(function () use ($order) {
            // Release any reserved stock back to available before deleting the order.
            $reservedItems = $order->items()->with('product')->get();

            foreach ($reservedItems as $item) {
                $remaining = $item->quantity;

                // Find reserved entries for this product, newest first (reverse of reservation order)
                $reservedEntries = StockEntry::where('order_id', $order->id)
                    ->where('product_id', $item->product_id)
                    ->where('status', 'reserved')
                    ->orderByDesc('created_at')
                    ->lockForUpdate()
                    ->get();

                foreach ($reservedEntries as $reservedEntry) {
                    if ($remaining <= 0) {
                        break;
                    }

                    // How much of this entry we will release
                    $releaseQty = min((float) $remaining, (float) $reservedEntry->quantity);

                    if ($releaseQty <= 0) {
                        continue;
                    }

                    // Reduce reserved entry quantity
                    $reservedEntry->quantity -= $releaseQty;

                    if ($releaseQty > 0) {
                        StockMovement::recordFor(
                            $reservedEntry,
                            'reservation-release-out',
                            $releaseQty * -1,
                            'Released from deleted order #'.$order->id,
                            $order->id
                        );
                    }

                    if ($reservedEntry->quantity <= 0) {
                        $reservedEntry->quantity = 0;
                    }

                    $reservedEntry->save();

                    // Add released quantity back to available for same warehouse/batch
                    $availableEntry = StockEntry::firstOrCreate(
                        [
                            'warehouse_id' => $reservedEntry->warehouse_id,
                            'warehouse_location_id' => $reservedEntry->warehouse_location_id,
                            'product_id' => $reservedEntry->product_id,
                            'batch_id' => $reservedEntry->batch_id,
                            'status' => 'available',
                        ],
                        [
                            'quantity' => 0,
                        ]
                    );

                    $availableEntry->quantity += $releaseQty;
                    $availableEntry->save();

                    StockMovement::recordFor(
                        $availableEntry,
                        'reservation-release-in',
                        $releaseQty,
                        'Released from deleted order #'.$order->id,
                        $order->id
                    );

                    $remaining -= $releaseQty;
                }

                if ($remaining > 0.00001) {
                    throw ValidationException::withMessages([
                        'order' => ['Reserved stock could not be safely matched to this order. Review legacy reservations before deleting it.'],
                    ]);
                }
            }

            // Delete dependent records first to satisfy foreign key constraints
            Delivery::where('order_id', $order->id)->delete();
            StockMovement::where('order_id', $order->id)->delete();
            $order->items()->delete();
            $order->statusHistory()->delete();

            $order->delete();
        });

        return redirect()->route('admin.orders.index')->with('status', 'Order deleted.');
    }

    protected function acceptedUnitPrice(string $buyerType, ?Product $product, float $unitPrice): float
    {
        $mrp = (float) ($product->mrp ?? 0);

        if ($mrp > 0 && $unitPrice - $mrp > 0.00001) {
            throw ValidationException::withMessages([
                'items' => [($product->name ?? 'Product').' cannot be sold above MRP '.number_format($mrp, 2).'.'],
            ]);
        }

        if ($buyerType === 'client' && $mrp <= 0 && $unitPrice <= 0) {
            throw ValidationException::withMessages([
                'items' => [($product->name ?? 'This product').' has no MRP. Type the selling price.'],
            ]);
        }

        return $unitPrice;
    }

    protected function salesType(string $orderType): ?SalesMasterOption
    {
        return SalesMasterOption::findCode(SalesMasterOption::ORDER_TYPE, $orderType);
    }

    protected function resolveUnitPrice(string $orderType, float $unitPrice): float
    {
        $type = $this->salesType($orderType);
        $zero = $type
            ? (! $type->billable || $type->counts_as_return)
            : in_array($orderType, ['sample', 'return'], true);

        if ($zero) {
            return 0.0;
        }

        return round($unitPrice, 2);
    }

    protected function orderTypeRequiresReservation(string $orderType): bool
    {
        $type = $this->salesType($orderType);

        return $type ? $type->reserves_stock : $orderType !== 'return';
    }

    protected function orderTypeSupportsCommission(string $orderType): bool
    {
        $type = $this->salesType($orderType);

        return $type ? $type->earns_commission : in_array($orderType, ['regular', 'bulk'], true);
    }

    protected function usesCredit(?string $paymentMode, string $orderType): bool
    {
        $payment = SalesMasterOption::findCode(SalesMasterOption::PAYMENT_METHOD, $paymentMode);
        $isCredit = $payment ? $payment->is_credit : $paymentMode === 'credit';
        $type = $this->salesType($orderType);
        $canUseCredit = $type
            ? ($type->billable && ! $type->counts_as_return)
            : in_array($orderType, ['regular', 'bulk'], true);

        return $isCredit && $canUseCredit;
    }

    protected function enforceCreditLimit(Order $order, float $proposedTotal, ?string $paymentMode): void
    {
        if (! $this->usesCredit($paymentMode, $order->order_type) || ! $order->agent_id) {
            return;
        }

        $agent = Agent::findOrFail($order->agent_id);
        $creditLimit = (float) ($agent->credit_limit ?? 0);
        if ($creditLimit <= 0) {
            return;
        }

        $existingOutstanding = Invoice::whereHas('order', function ($query) use ($agent) {
            $query->where('agent_id', $agent->id);
        })->get()->sum(fn (Invoice $invoice) => (float) $invoice->outstanding);

        $availableAdvances = AgentAdvance::where('agent_id', $agent->id)
            ->whereIn('status', ['open', 'partial'])
            ->get()
            ->sum(fn (AgentAdvance $advance) => $advance->available_amount);

        $projectedExposure = max($existingOutstanding + $proposedTotal - $availableAdvances, 0);

        if ($projectedExposure > $creditLimit + 0.00001) {
            throw ValidationException::withMessages([
                'agent_id' => ['This order exceeds the agent credit limit after considering open advances/prepayments.'],
            ]);
        }
    }
}
