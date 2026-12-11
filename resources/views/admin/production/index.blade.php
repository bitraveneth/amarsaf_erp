@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-admin.page-header
        title="Production orders & runs"
        subtitle="Create production orders for batches, record actual runs, QC, and stock posting."
        icon="manufacturing"
    >
        <x-slot:actions>
            <a href="{{ route('admin.production.create') }}"
               data-tour="production-primary-action"
               class="erp-btn-primary inline-flex items-center gap-2">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                New production order
            </a>
        </x-slot:actions>
    </x-admin.page-header>

    <section class="flex flex-col gap-6">
        <x-dashboard.section-header title="Output by line" class="!mb-0">
            <x-slot:actions>
                <x-dashboard.period-filter
                    variant="compact"
                    :action="route('admin.production.index')"
                    :range="$outputRange"
                    :from="$outputFrom->toDateString()"
                    :to="$outputTo->toDateString()"
                    :range-options="$outputRangeOptions"
                    :period-label="$outputPeriodLabel"
                />
            </x-slot:actions>
        </x-dashboard.section-header>
        @if($outputCards !== [])
            <x-dashboard.snapshot-kpis :show-header="false" :cards="$outputCards" />
        @else
            <p class="text-sm text-gray-500 dark:text-gray-400">No production was recorded in this period.</p>
        @endif
    </section>

    <!-- Status Message -->

    <!-- Production Runs Table -->
    <x-dashboard.snapshot-kpis
        :show-header="false"
        :cards="[
            ['label' => 'Runs', 'numeric' => number_format($productionStats['total']), 'caption' => 'All production runs', 'tone' => 'brand', 'icon' => 'production'],
            ['label' => 'Pending QC', 'numeric' => number_format($productionStats['pending_qc']), 'caption' => 'Waiting for quality check', 'tone' => 'orange', 'valueTone' => $productionStats['pending_qc'] > 0 ? 'warning' : 'neutral', 'icon' => 'alert'],
            ['label' => 'Approved', 'numeric' => number_format($productionStats['approved']), 'caption' => 'Approved or partial', 'tone' => 'success', 'icon' => 'orders'],
            ['label' => 'In stock', 'numeric' => number_format($productionStats['stock']), 'caption' => 'Posted to the warehouse', 'tone' => 'blue', 'icon' => 'production'],
        ]"
    />

    @php
        $totalRuns = $productionStats['total'];
        $stockFilter = $stockFilter ?? 'all';
        $runFilters = [
            ['value' => 'all', 'label' => 'All', 'count' => $productionStats['total']],
            ['value' => 'qc', 'label' => 'Waiting for QC', 'count' => $productionStats['pending_qc']],
            ['value' => 'confirm', 'label' => 'Confirm stock', 'count' => $productionStats['awaiting_stock']],
            ['value' => 'in_stock', 'label' => 'In stock', 'count' => $productionStats['stock']],
        ];
    @endphp

    <div class="erp-po-index-filters">
        @foreach($runFilters as $filter)
            <a href="{{ route('admin.production.index', array_filter(array_merge(request()->only(['range', 'from', 'to']), $filter['value'] === 'all' ? [] : ['stock' => $filter['value']]))) }}"
               @class(['erp-po-index-filter', 'is-active' => $stockFilter === $filter['value']])>
                {{ $filter['label'] }}
                <span class="ml-1.5 tabular-nums opacity-80">{{ number_format($filter['count']) }}</span>
            </a>
        @endforeach
    </div>

    @if($productionStats['total'] > 0)
        <!-- Runs Table -->
        <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-sm dark:border-gray-800 dark:bg-gray-900 overflow-hidden">
            <div class="border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">Production Runs</h3>
                    <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        {{ $totalRuns }} total runs
                    </span>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 dark:bg-gray-800/50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Product</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Order No.</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Quantity</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Status</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">QC</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Stock</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                        @forelse($runs as $run)
                            @php
                                $statusColors = [
                                    'planned' => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-400',
                                    'confirmed' => 'bg-blue-light-100 text-blue-light-700 dark:bg-blue-light-500/20 dark:text-blue-light-400',
                                    'in_progress' => 'bg-brand-100 text-brand-700 dark:bg-brand-500/20 dark:text-brand-400',
                                    'completed' => 'bg-success-100 text-success-700 dark:bg-success-500/20 dark:text-success-400',
                                    'cancelled' => 'bg-error-100 text-error-700 dark:bg-error-500/20 dark:text-error-400',
                                ];
                                $statusColor = $statusColors[$run->status ?? 'confirmed'] ?? 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-400';
                                
                                $qcColors = [
                                    'pending' => 'bg-orange-100 text-orange-800 dark:bg-orange-500/25 dark:text-orange-100',
                                    'approved' => 'bg-success-100 text-success-800 dark:bg-success-500/25 dark:text-success-100',
                                    'partial' => 'bg-blue-light-100 text-blue-light-800 dark:bg-blue-light-500/25 dark:text-blue-100',
                                    'rejected' => 'bg-error-100 text-error-800 dark:bg-error-500/25 dark:text-error-100',
                                ];
                                $qcColor = $qcColors[$run->qc_status] ?? 'bg-orange-100 text-orange-800 dark:bg-orange-500/25 dark:text-orange-100';

                                $canConfirmStock = $run->isQcReadyForStock()
                                    && auth()->user()?->hasAnyRole(['admin', 'super_admin', 'warehouse_officer']);
                                $isStockConfirmed = $run->stock_confirmed_at !== null;
                            @endphp
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="px-4 py-3">
                                    <a href="{{ route('admin.production.show', $run) }}" class="text-sm font-medium text-gray-900 hover:text-brand-600 dark:text-white dark:hover:text-brand-300">
                                        {{ $run->product->name ?? '—' }}
                                    </a>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="font-mono text-xs text-gray-600 dark:text-gray-400">
                                        {{ $run->order_number ?? '—' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <span class="text-sm font-semibold text-gray-900 dark:text-white">
                                        {{ number_format($run->quantity) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium {{ $statusColor }}">
                                        <svg class="h-1.5 w-1.5 fill-current" viewBox="0 0 6 6">
                                            <circle cx="3" cy="3" r="3" />
                                        </svg>
                                        {{ ucfirst($run->status ?? 'confirmed') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium {{ $qcColor }}">
                                        <svg class="h-1.5 w-1.5 fill-current" viewBox="0 0 6 6">
                                            <circle cx="3" cy="3" r="3" />
                                        </svg>
                                        {{ ucfirst($run->qc_status ?: 'pending') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if($isStockConfirmed)
                                        <span class="inline-flex items-center rounded-full bg-success-100 px-2.5 py-1 text-xs font-semibold text-success-800 dark:bg-success-500/25 dark:text-success-100">In stock</span>
                                    @elseif($canConfirmStock)
                                        <form action="{{ route('admin.production.confirm-stock', $run) }}"
                                              method="POST"
                                              onsubmit="return confirm('Confirm stock to warehouse for this run?');"
                                              class="inline">
                                            @csrf
                                            <button type="submit" class="erp-btn-action-success">
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                                </svg>
                                                Confirm stock
                                            </button>
                                        </form>
                                    @elseif(in_array($run->qc_status, ['approved', 'partial'], true))
                                        <span class="inline-flex items-center rounded-full bg-blue-100 px-2.5 py-1 text-xs font-semibold text-blue-800 dark:bg-blue-500/25 dark:text-blue-100">Waiting for warehouse</span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-orange-100 px-2.5 py-1 text-xs font-semibold text-orange-800 dark:bg-orange-500/25 dark:text-orange-100">Waiting for QC</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.production.show', $run) }}" class="erp-btn-action">
                                        Open
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">No runs in this view.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if(method_exists($runs, 'links'))
                <div class="border-t border-gray-100 px-6 py-4 dark:border-gray-800">
                    {{ $runs->links() }}
                </div>
            @endif
        </div>
    @else
        <!-- Empty State -->
        <div class="rounded-2xl border border-gray-200 bg-white p-12 text-center shadow-theme-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="mx-auto w-24 h-24 mb-4 text-gray-300 dark:text-gray-700">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" 
                          d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" 
                          d="M8 7h8M8 11h6M8 15h4"/>
                </svg>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No production runs</h3>
            <p class="text-gray-600 dark:text-gray-400 mb-6 max-w-md mx-auto">
                No production runs have been recorded yet. Create your first production order to start manufacturing.
            </p>
            <a href="{{ route('admin.production.create') }}" 
               class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-theme-sm hover:bg-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/50">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                New Production order
            </a>
        </div>
    @endif
</div>
@endsection
