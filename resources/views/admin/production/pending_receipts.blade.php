@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">
                    Pending Stock Receipts
                </h1>
                <span class="inline-flex items-center rounded-full bg-brand-50 px-3 py-1 text-xs font-medium text-brand-700 dark:bg-brand-500/20 dark:text-brand-400">
                    Warehouse
                </span>
            </div>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                QC approved production runs waiting for warehouse confirmation.
            </p>
        </div>
        <a href="{{ route('admin.production.index') }}" 
           class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-white/[0.03]">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Back to Production Runs
        </a>
    </div>

    <!-- Status Message -->

    @if($runs->isEmpty())
        <!-- Empty State -->
        <div class="rounded-2xl border border-gray-200 bg-white p-12 text-center shadow-theme-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="mx-auto w-24 h-24 mb-4 text-gray-300 dark:text-gray-700">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" 
                          d="M5 13l4 4L19 7"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" 
                          d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No pending receipts</h3>
            <p class="text-gray-600 dark:text-gray-400 mb-6 max-w-md mx-auto">
                All QC approved production runs have been confirmed to stock. No pending warehouse confirmations at this time.
            </p>
            <a href="{{ route('admin.production.index') }}" 
               class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-theme-sm hover:bg-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/50">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                View Production Runs
            </a>
        </div>
    @else
        <!-- Summary Stats -->
        @php
            $totalQty = $runs->sum('quantity');
            $uniqueProducts = $runs->pluck('product_id')->unique()->count();
            $uniqueWarehouses = $runs->pluck('warehouse_id')->unique()->count();
        @endphp

        <x-dashboard.snapshot-kpis
            :show-header="false"
            :cards="[
                ['label' => 'Pending receipts', 'numeric' => number_format($runs->count()), 'caption' => 'Waiting for warehouse confirmation', 'tone' => 'brand', 'valueTone' => 'warning', 'icon' => 'bills'],
                ['label' => 'Total quantity', 'numeric' => number_format($totalQty), 'caption' => 'Units ready to post', 'tone' => 'blue', 'icon' => 'orders'],
                ['label' => 'Products', 'numeric' => number_format($uniqueProducts), 'caption' => 'Distinct finished goods', 'tone' => 'success', 'icon' => 'production'],
                ['label' => 'Warehouses', 'numeric' => number_format($uniqueWarehouses), 'caption' => 'Locations in this queue', 'tone' => 'orange', 'icon' => 'delivery'],
            ]"
        />

        <!-- Pending Receipts Table -->
        <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-sm dark:border-gray-800 dark:bg-gray-900 overflow-hidden">
            <div class="border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">Pending Warehouse Confirmations</h3>
                    <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        {{ $runs->count() }} pending {{ Str::plural('receipt', $runs->count()) }}
                    </span>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 dark:bg-gray-800/50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Product</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Batch</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Warehouse</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Qty</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">QC by</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                        @foreach($runs as $run)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="px-4 py-3">
                                    <p class="text-sm font-medium text-gray-900 dark:text-white">
                                        {{ $run->product->name ?? '—' }}
                                    </p>
                                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                        {{ \Carbon\Carbon::parse($run->created_at)->format('d M Y') }}
                                        @if($run->product?->sku)
                                            · {{ $run->product->sku }}
                                        @endif
                                    </p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-mono text-sm font-medium text-gray-900 dark:text-white">
                                        {{ $run->batch->batch_code ?? '—' }}
                                    </p>
                                    @if($run->order_number)
                                        <p class="mt-0.5 font-mono text-xs text-gray-500 dark:text-gray-400">{{ $run->order_number }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <span class="text-sm text-gray-700 dark:text-gray-300">
                                        {{ $run->warehouse->name ?? '—' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <span class="text-sm font-semibold text-gray-900 dark:text-white">
                                        {{ number_format($run->quantity, 0) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="text-sm text-gray-700 dark:text-gray-300">
                                        {{ $run->approver->name ?? '—' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <form action="{{ route('admin.production.confirm-stock', $run) }}" 
                                          method="POST" 
                                          onsubmit="return confirm('Confirm receipt of {{ number_format($run->quantity) }} cartons of {{ $run->product->name ?? 'this product' }} to {{ $run->warehouse->name ?? 'warehouse' }}?');"
                                          class="inline">
                                        @csrf
                                        <button type="submit" 
                                                class="erp-btn-action-success">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            Confirm Stock
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="flex items-center justify-between">
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Confirm stock to receive finished goods into warehouse inventory.
            </p>
            <div class="flex items-center gap-2">
                <button onclick="window.print()" 
                        class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-white/[0.03]">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    Print List
                </button>
            </div>
        </div>
    @endif
</div>
@endsection