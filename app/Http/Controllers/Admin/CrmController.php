<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\CustomerComplaint;
use App\Models\Employee;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Order;
use App\Models\SalesMasterOption;
use App\Models\SalesTarget;
use App\Models\VisitPlan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class CrmController extends Controller
{
    public function __invoke(Request $request)
    {
        $month = $request->filled('month')
            ? Carbon::parse($request->query('month').'-01')->startOfMonth()
            : Carbon::now()->startOfMonth();
        $from = $month->copy()->startOfMonth();
        $to = $month->copy()->endOfMonth();
        $fromDate = $from->toDateString();
        $toDate = $to->toDateString();

        $invoices = Invoice::query()
            ->with(['items.product', 'creditNotes', 'order.agent', 'order.client'])
            ->whereDate('issued_at', '>=', $fromDate)
            ->whereDate('issued_at', '<=', $toDate)
            ->whereHas('order', function ($order) {
                $order->whereNotNull('agent_id')->orWhereNotNull('client_id');
            })
            ->get();

        $netSales = round((float) $invoices->sum(
            fn (Invoice $invoice) => $invoice->netSalesAfterCreditsInRange($fromDate, $toDate)
        ), 2);

        $companyTarget = SalesTarget::query()
            ->where('kind', SalesTarget::KIND_COMPANY)
            ->whereDate('period_start', $fromDate)
            ->whereDate('period_end', $toDate)
            ->first();
        if ($companyTarget) {
            $targetAmount = (float) $companyTarget->target_value;
        } else {
            $agentTarget = (float) SalesTarget::query()
                ->where('kind', SalesTarget::KIND_AGENT)
                ->whereDate('period_start', $fromDate)
                ->whereDate('period_end', $toDate)
                ->sum('target_value');
            $targetAmount = $agentTarget > 0
                ? $agentTarget
                : (float) SalesTarget::query()
                    ->where('kind', SalesTarget::KIND_EMPLOYEE)
                    ->whereDate('period_start', $fromDate)
                    ->whereDate('period_end', $toDate)
                    ->sum('target_value');
        }

        $outstanding = round((float) Invoice::query()
            ->with(['receipts', 'creditNotes', 'advanceApplications'])
            ->whereIn('status', ['issued', 'adjusted'])
            ->get()
            ->sum(fn (Invoice $invoice) => (float) $invoice->outstanding), 2);

        $pendingOrders = Order::query()
            ->with('agent')
            ->whereNotIn('order_type', SalesMasterOption::returnCodes())
            ->whereNotIn('status', ['delivered'])
            ->latest('id')
            ->limit(8)
            ->get();
        $pendingCount = Order::query()
            ->whereNotIn('order_type', SalesMasterOption::returnCodes())
            ->whereNotIn('status', ['delivered'])
            ->count();

        $activeDistributors = Agent::query()->where('is_active', true)->where('channel', Agent::CHANNEL_DISTRIBUTOR)->count();
        $activeDealers = Agent::query()->where('is_active', true)->where('channel', Agent::CHANNEL_DEALER)->count();

        $newCustomers = Agent::query()
            ->whereDate('created_at', '>=', $fromDate)
            ->whereDate('created_at', '<=', $toDate)
            ->orderByDesc('created_at')
            ->get();

        $openComplaints = CustomerComplaint::query()->where('status', '!=', CustomerComplaint::RESOLVED)->count();

        return view('admin.crm.index', [
            'month' => $month,
            'currencyCode' => config('app.currency', 'BDT'),
            'netSales' => $netSales,
            'targetAmount' => $targetAmount,
            'achievement' => $targetAmount > 0 ? round(($netSales / $targetAmount) * 100, 1) : null,
            'outstanding' => $outstanding,
            'pendingOrders' => $pendingOrders,
            'pendingCount' => $pendingCount,
            'activeDistributors' => $activeDistributors,
            'activeDealers' => $activeDealers,
            'newCustomers' => $newCustomers,
            'openComplaints' => $openComplaints,
            'productSizes' => $this->productSizes($invoices, $from, $to),
            'districts' => $this->districtSales($invoices, $fromDate, $toDate),
            'salesmen' => $this->salesmen($from, $to, $fromDate, $toDate),
            'complaints' => CustomerComplaint::query()
                ->with(['agent', 'employee'])
                ->latest('opened_at')
                ->limit(6)
                ->get(),
        ]);
    }

    protected function productSizes(Collection $invoices, Carbon $from, Carbon $to): array
    {
        $buckets = [
            '500ml' => ['label' => '500 ml', 'qty' => 0.0, 'net' => 0.0],
            '1L' => ['label' => '1 L', 'qty' => 0.0, 'net' => 0.0],
            '2L' => ['label' => '2 L', 'qty' => 0.0, 'net' => 0.0],
            '20L' => ['label' => '20 L', 'qty' => 0.0, 'net' => 0.0],
            'Other' => ['label' => 'Other', 'qty' => 0.0, 'net' => 0.0],
        ];

        foreach ($invoices as $invoice) {
            $invoiceNet = max((float) $invoice->net_total, 0.0);
            $creditNet = min($invoice->creditNotesNetTotalInRange($from, $to), $invoiceNet);

            foreach ($invoice->items as $item) {
                $lineTotal = (float) $item->line_total;
                $creditShare = $invoiceNet > 0 ? $creditNet * ($lineTotal / $invoiceNet) : 0.0;
                $key = $this->sizeBucket($item);
                $buckets[$key]['qty'] += (float) $item->quantity;
                $buckets[$key]['net'] += max(0.0, $lineTotal - $creditShare);
            }
        }

        return $buckets;
    }

    protected function sizeBucket(InvoiceItem $item): string
    {
        $product = $item->product;
        $ml = (int) ($product->volume_ml ?? 0);
        $text = strtolower(trim(($product->size ?? '').' '.($product->sku ?? '').' '.($product->name ?? '')));

        if ($ml >= 18000 || preg_match('/20\s?l/', $text)) {
            return '20L';
        }
        if (($ml >= 1800 && $ml < 4000) || preg_match('/(^|[^0-9])2\s?l([^0-9]|$)/', $text)) {
            return '2L';
        }
        if (($ml >= 750 && $ml < 1500) || preg_match('/(^|[^0-9])1\s?l([^0-9]|$)/', $text)) {
            return '1L';
        }
        if (($ml > 0 && $ml <= 600) || str_contains($text, '500')) {
            return '500ml';
        }

        return 'Other';
    }

    protected function districtSales(Collection $invoices, string $from, string $to): Collection
    {
        return $invoices
            ->groupBy(function (Invoice $invoice) {
                $agent = $invoice->order?->agent;
                $client = $invoice->order?->client;
                $district = trim((string) ($client?->district ?: $agent?->district ?: $agent?->zone ?: ''));

                return $district !== '' ? $district : 'Unassigned';
            })
            ->map(function (Collection $group, string $district) use ($from, $to) {
                return [
                    'district' => $district,
                    'net' => round((float) $group->sum(
                        fn (Invoice $invoice) => $invoice->netSalesAfterCreditsInRange($from, $to)
                    ), 2),
                    'invoices' => $group->count(),
                ];
            })
            ->sortByDesc('net')
            ->values();
    }

    protected function salesmen(Carbon $from, Carbon $to, string $fromDate, string $toDate): Collection
    {
        $targets = SalesTarget::query()
            ->where('kind', SalesTarget::KIND_EMPLOYEE)
            ->whereDate('period_start', $fromDate)
            ->whereDate('period_end', $toDate)
            ->get()
            ->keyBy('employee_id');

        $plans = Schema::hasTable('visit_plans')
            ? VisitPlan::query()->whereDate('date', '>=', $fromDate)->whereDate('date', '<=', $toDate)->get()
            : collect();

        $employeeIds = $targets->keys()
            ->merge($plans->pluck('employee_id'))
            ->merge(
                Employee::query()
                    ->where(function ($query) {
                        $query->where('department', 'like', '%sales%')
                            ->orWhere('job_position', 'like', '%sales%');
                    })
                    ->pluck('id')
            )
            ->filter()
            ->unique()
            ->values();

        $employees = Employee::query()->whereIn('id', $employeeIds)->orderBy('name')->get();
        $newAgentIds = Agent::query()
            ->whereDate('created_at', '>=', $fromDate)
            ->whereDate('created_at', '<=', $toDate)
            ->pluck('id');

        return $employees->map(function (Employee $employee) use ($targets, $plans, $newAgentIds, $fromDate, $toDate) {
            $mine = $plans->where('employee_id', $employee->id);
            $visitedIds = $mine
                ->whereIn('status', ['visited', 'completed'])
                ->pluck('agent_id')
                ->filter()
                ->unique()
                ->values();
            $target = $targets->get($employee->id);

            return [
                'name' => $employee->name,
                'role' => $employee->job_position ?: $employee->department,
                'visits' => $mine->count(),
                'shops' => $visitedIds->count(),
                'new_shops' => $visitedIds->intersect($newAgentIds)->count(),
                'sales' => $this->salesForEmployee($employee, $visitedIds, $fromDate, $toDate),
                'target' => $target ? (float) $target->target_value : null,
            ];
        })->sortByDesc('sales')->values();
    }

    protected function salesForEmployee(Employee $employee, Collection $visitedIds, string $from, string $to): float
    {
        $query = Invoice::query()
            ->with('creditNotes')
            ->whereDate('issued_at', '>=', $from)
            ->whereDate('issued_at', '<=', $to)
            ->whereHas('order.agent');

        if ($visitedIds->isNotEmpty()) {
            $query->whereHas('order', fn ($order) => $order->whereIn('agent_id', $visitedIds));
        } elseif ($employee->work_zone) {
            $query->whereHas('order.agent', fn ($agent) => $agent->where('zone', $employee->work_zone));
        } else {
            return 0.0;
        }

        return round((float) $query->get()->sum(
            fn (Invoice $invoice) => $invoice->netSalesAfterCreditsInRange($from, $to)
        ), 2);
    }
}
