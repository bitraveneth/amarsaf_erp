@extends('layouts.app')

@section('content')
<div class="erp-dash-page">
    <x-dashboard.hero
        eyebrow="Sales"
        title="CRM"
        subtitle="Monthly sales, shops, districts, and complaints for {{ $month->format('F Y') }}."
    >
        <x-slot:actions>
            <a href="{{ route('admin.complaints.create') }}" class="erp-btn-primary">Log complaint</a>
            <a href="{{ route('admin.complaints.index') }}" class="erp-btn-secondary">Complaints</a>
            <form method="GET" action="{{ route('admin.crm.index') }}" class="flex items-center gap-2">
                <input type="month" name="month" value="{{ $month->format('Y-m') }}"
                       class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                <button type="submit" class="erp-btn-secondary">Show</button>
            </form>
        </x-slot:actions>
    </x-dashboard.hero>

    <div class="erp-dash-kpi-grid">
        <x-dashboard.kpi
            label="Net sales"
            :value="$currencyCode . ' ' . number_format($netSales, 0)"
            :hint="$targetAmount > 0 ? 'Target ' . number_format($targetAmount, 0) : 'No target set for this month'"
        />
        <x-dashboard.kpi
            label="Vs target"
            tone="brand"
            :value="$achievement !== null ? $achievement . '%' : '—'"
            hint="Invoiced sales against the monthly target"
        />
        <x-dashboard.kpi
            label="Outstanding"
            tone="warning"
            :value="$currencyCode . ' ' . number_format($outstanding, 0)"
            hint="Open customer invoices"
        />
        <x-dashboard.kpi
            label="Pending orders"
            :value="number_format($pendingCount)"
            hint="Not delivered yet"
        />
        <x-dashboard.kpi label="Distributors" tone="success" :value="number_format($activeDistributors)" hint="Active" />
        <x-dashboard.kpi label="Dealers" tone="success" :value="number_format($activeDealers)" hint="Active" />
        <x-dashboard.kpi label="New customers" :value="number_format($newCustomers->count())" hint="Shops added this month" />
        <x-dashboard.kpi label="Open complaints" tone="danger" :value="number_format($openComplaints)" hint="Not resolved" />
    </div>

    <div class="erp-dash-layout-thirds">
        <x-dashboard.panel title="Product sales" subtitle="500 ml, 1 L, 2 L, and 20 L">
            <table class="erp-table w-full text-sm">
                <thead>
                    <tr>
                        <th class="text-left">Size</th>
                        <th class="text-right">Qty</th>
                        <th class="text-right">Net</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($productSizes as $row)
                        @continue($row['label'] === 'Other' && (float) $row['qty'] === 0.0)
                        <tr>
                            <td>{{ $row['label'] }}</td>
                            <td class="text-right">{{ number_format($row['qty'], 0) }}</td>
                            <td class="text-right">{{ number_format($row['net'], 0) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-dashboard.panel>

        <x-dashboard.panel title="District sales" subtitle="Invoiced net by shop district">
            <table class="erp-table w-full text-sm">
                <thead>
                    <tr>
                        <th class="text-left">District</th>
                        <th class="text-right">Invoices</th>
                        <th class="text-right">Net</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($districts as $row)
                        <tr>
                            <td>{{ $row['district'] }}</td>
                            <td class="text-right">{{ number_format($row['invoices']) }}</td>
                            <td class="text-right">{{ number_format($row['net'], 0) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-gray-500">No invoices this month.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-dashboard.panel>

        <x-dashboard.panel title="Pending orders" subtitle="Latest orders still open">
            <table class="erp-table w-full text-sm">
                <thead>
                    <tr>
                        <th class="text-left">Shop</th>
                        <th class="text-left">Status</th>
                        <th class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pendingOrders as $order)
                        <tr>
                            <td>{{ $order->agent?->name ?? '—' }}</td>
                            <td>{{ ucfirst($order->status) }}</td>
                            <td class="text-right">{{ number_format($order->total, 0) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-gray-500">No pending orders.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-dashboard.panel>
    </div>

    <x-dashboard.panel title="Salesman performance" subtitle="Visits, new shops, and sales this month">
        <table class="erp-table w-full text-sm">
            <thead>
                <tr>
                    <th class="text-left">Salesman</th>
                    <th class="text-right">Visits</th>
                    <th class="text-right">Shops</th>
                    <th class="text-right">New</th>
                    <th class="text-right">Sales</th>
                    <th class="text-right">Target</th>
                </tr>
            </thead>
            <tbody>
                @forelse($salesmen as $row)
                    <tr>
                        <td>
                            <div class="font-medium">{{ $row['name'] }}</div>
                            @if($row['role'])
                                <div class="text-xs text-gray-500">{{ $row['role'] }}</div>
                            @endif
                        </td>
                        <td class="text-right">{{ number_format($row['visits']) }}</td>
                        <td class="text-right">{{ number_format($row['shops']) }}</td>
                        <td class="text-right">{{ number_format($row['new_shops']) }}</td>
                        <td class="text-right">{{ number_format($row['sales'], 0) }}</td>
                        <td class="text-right">{{ $row['target'] !== null ? number_format($row['target'], 0) : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-gray-500">No sales staff this month.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-dashboard.panel>

    <div class="grid gap-6 xl:grid-cols-2">
        <x-dashboard.panel title="New customers" :subtitle="$newCustomers->count() > 8 ? 'Latest 8 of '.$newCustomers->count().' added this month' : 'Distributors and dealers added this month'">
            <table class="erp-table w-full text-sm">
                <thead>
                    <tr>
                        <th class="text-left">Name</th>
                        <th class="text-left">Channel</th>
                        <th class="text-left">District</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($newCustomers->take(8) as $agent)
                        <tr>
                            <td>{{ $agent->name }}</td>
                            <td>{{ $agent->categoryLabel() }}</td>
                            <td>{{ $agent->district ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-gray-500">No new shops this month.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-dashboard.panel>

        <x-dashboard.panel title="Complaints" subtitle="Latest customer complaints">
            <table class="erp-table w-full text-sm">
                <thead>
                    <tr>
                        <th class="text-left">Subject</th>
                        <th class="text-left">Shop</th>
                        <th class="text-left">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($complaints as $complaint)
                        <tr>
                            <td>{{ $complaint->subject }}</td>
                            <td>{{ $complaint->agent?->name ?? '—' }}</td>
                            <td>{{ \App\Models\CustomerComplaint::statuses()[$complaint->status] ?? $complaint->status }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-gray-500">No complaints yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-4 flex gap-3 text-sm">
                <a href="{{ route('admin.reports.ar-aging') }}" class="text-brand-600">Receivables aging</a>
                <a href="{{ route('admin.sales-targets.index', ['month' => $month->format('Y-m')]) }}" class="text-brand-600">Sales targets</a>
                <a href="{{ route('admin.orders.index') }}" class="text-brand-600">Orders</a>
            </div>
        </x-dashboard.panel>
    </div>
</div>
@endsection
