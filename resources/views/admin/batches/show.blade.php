@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-admin.page-header
        title="Batch {{ $batch->batch_code }}"
        :subtitle="$batch->product->name ?? 'Unknown product'"
        icon="batch"
    >
        <x-slot:actions>
            <span class="inline-flex items-center rounded-full border border-gray-200 bg-white px-3 py-1 text-xs font-medium text-gray-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                QC
                <span class="ml-1 inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold
                    @if($batch->qc_status === 'approved')
                        bg-success-100 text-success-700 dark:bg-success-900/40 dark:text-success-300
                    @elseif($batch->qc_status === 'rejected')
                        bg-error-100 text-error-700 dark:bg-error-900/40 dark:text-error-300
                    @else
                        bg-warning-100 text-warning-700 dark:bg-warning-900/40 dark:text-warning-300
                    @endif">
                    {{ ucfirst($batch->qc_status) }}
                </span>
            </span>
        </x-slot:actions>
    </x-admin.page-header>

    <x-dashboard.snapshot-kpis
        :show-header="false"
        :cards="[
            ['label' => 'Produced', 'numeric' => number_format($producedQty), 'caption' => 'From confirmed production runs', 'tone' => 'brand', 'icon' => 'production'],
            ['label' => 'On hand', 'numeric' => number_format($onHandQty, 2), 'caption' => 'Available across all warehouses', 'tone' => 'success', 'valueTone' => 'neutral', 'icon' => 'check'],
            ['label' => 'Reserved', 'numeric' => number_format($reservedQty, 2), 'caption' => 'Linked to open orders', 'tone' => 'orange', 'valueTone' => $reservedQty > 0 ? 'warning' : 'neutral', 'icon' => 'orders'],
            ['label' => 'Written off', 'numeric' => number_format($writtenOffQty, 2), 'caption' => 'Expired, wasted, or production loss', 'tone' => 'error', 'valueTone' => $writtenOffQty > 0 ? 'danger' : 'neutral', 'icon' => 'alert'],
            ['label' => 'Customer returns', 'numeric' => number_format($customerReturnQty, 2), 'caption' => 'Returned from the field', 'tone' => 'purple', 'valueTone' => $customerReturnQty > 0 ? 'warning' : 'neutral', 'icon' => 'returns'],
            ['label' => 'Production date', 'numeric' => optional($batch->production_date)->format('d M Y') ?? '—', 'caption' => 'Expires ' . (optional($batch->expiry_date)->format('d M Y') ?? 'not set'), 'tone' => 'blue', 'icon' => 'calendar'],
        ]"
    />

    {{-- Production runs --}}
    @if($batch->productionRuns->isNotEmpty())
        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-medium text-gray-900 dark:text-white">Production runs</h2>
                    <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        {{ $batch->productionRuns->count() }}
                    </span>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 dark:bg-gray-800/50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Order</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Warehouse</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Quantity</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Status</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Stock confirmed</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                        @foreach($batch->productionRuns as $run)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="px-4 py-3">
                                    <a href="{{ route('admin.production.show', $run) }}" class="font-mono text-sm font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400">
                                        {{ $run->order_number ?? '—' }}
                                    </a>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">
                                    {{ $run->warehouse->name ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-right text-sm font-semibold text-gray-900 dark:text-white">
                                    {{ number_format($run->quantity) }}
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                        {{ ucfirst($run->status ?? 'planned') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">
                                    {{ optional($run->stock_confirmed_at)->format('d M Y H:i') ?? '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Current stock by warehouse --}}
    @php
        $entriesByWarehouse = $batch->stockEntries->groupBy('warehouse_id');
    @endphp
    @if($entriesByWarehouse->isNotEmpty())
        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-medium text-gray-900 dark:text-white">Current stock by warehouse</h2>
                    <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        {{ $entriesByWarehouse->count() }}
                    </span>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 dark:bg-gray-800/50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Warehouse</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Location</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Available</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Reserved</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                        @foreach($entriesByWarehouse as $warehouseId => $entries)
                            @php
                                $warehouse = $entries->first()->warehouse ?? null;
                                $available = $entries->where('status', 'available')->sum('quantity');
                                $reserved  = $entries->where('status', 'reserved')->sum('quantity');
                            @endphp
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-white">
                                    {{ $warehouse->name ?? 'Warehouse #'.$warehouseId }}
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">
                                    {{ $warehouse->location ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-right text-sm font-semibold text-success-600 dark:text-success-400">
                                    {{ number_format($available, 2) }}
                                </td>
                                <td class="px-4 py-3 text-right text-sm font-semibold text-warning-600 dark:text-warning-400">
                                    {{ number_format($reserved, 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-sm dark:border-gray-800 dark:bg-gray-900">
        <div class="border-b border-gray-100 px-6 py-4 dark:border-gray-800">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-medium text-gray-900 dark:text-white">Movement timeline</h2>
                <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                    {{ $movements->count() }}
                </span>
            </div>
        </div>

        @if($movements->isEmpty())
            <div class="px-6 py-8 text-sm text-gray-500 dark:text-gray-400">
                No stock movements recorded yet for this batch.
            </div>
        @else
            <div class="divide-y divide-gray-200 dark:divide-gray-800">
                @foreach($movements as $movement)
                    @php
                        $entry    = $movement->stockEntry;
                        $order    = $movement->order;
                        $sign     = $movement->quantity >= 0 ? '+' : '−';
                        $quantity = number_format(abs($movement->quantity), 2);
                    @endphp
                    <div class="flex items-start gap-3 px-6 py-4 text-sm">
                        <div class="mt-1 h-2 w-2 flex-shrink-0 rounded-full
                            @if($movement->quantity < 0)
                                bg-error-500
                            @else
                                bg-success-500
                            @endif">
                        </div>
                        <div class="flex-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $movement->type_badge_class }}">
                                        {{ $movement->type_label }}
                                    </span>
                                    <span class="text-xs font-medium text-gray-500 dark:text-gray-400">
                                        {{ $sign }}{{ $quantity }} {{ $batch->product->uom ?? 'units' }}
                                    </span>
                                </div>
                                <span class="text-xs text-gray-400 dark:text-gray-500">
                                    {{ optional($movement->created_at)->format('d M Y, H:i') }}
                                </span>
                            </div>
                            <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                Warehouse: {{ $entry->warehouse->name ?? 'N/A' }}
                                @if($order)
                                    · Order:
                                    <a href="{{ route('admin.orders.show', $order) }}" class="text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300">
                                        #{{ $order->id }} ({{ $order->agent->name ?? 'Agent' }})
                                    </a>
                                @endif
                            </div>
                            @if($movement->notes)
                                <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    {{ $movement->notes }}
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
