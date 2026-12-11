@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-admin.page-header
        title="Deliveries"
        subtitle="Monitor vehicle assignments and proof of delivery."
    >
        <x-slot:actions>
            <a href="{{ route('admin.deliveries.create') }}" class="erp-btn-primary">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Schedule delivery
            </a>
        </x-slot:actions>
    </x-admin.page-header>

    <x-dashboard.snapshot-kpis
        :show-header="false"
        :cards="[
            ['label' => 'Deliveries', 'numeric' => number_format($deliveryStats['total']), 'caption' => 'All scheduled trips', 'tone' => 'brand', 'icon' => 'delivery'],
            ['label' => 'Waiting', 'numeric' => number_format($deliveryStats['waiting']), 'caption' => 'Not on the road yet', 'tone' => 'amber', 'icon' => 'alert'],
            ['label' => 'On the road', 'numeric' => number_format($deliveryStats['transit']), 'caption' => 'In transit', 'tone' => 'blue', 'valueTone' => $deliveryStats['transit'] > 0 ? 'brand' : 'neutral', 'icon' => 'delivery'],
            ['label' => 'Delivered', 'numeric' => number_format($deliveryStats['delivered']), 'caption' => 'Proof of delivery recorded', 'tone' => 'success', 'icon' => 'orders'],
        ]"
    />

    @if($deliveries->isNotEmpty())
        <!-- Deliveries Table -->
        <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-sm dark:border-gray-800 dark:bg-gray-900 overflow-hidden">
            <div class="border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">Scheduled Deliveries</h3>
                    <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        {{ $deliveries instanceof \Illuminate\Pagination\LengthAwarePaginator ? $deliveries->total() : $deliveries->count() }} total
                    </span>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 dark:bg-gray-800/50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Seq</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Order</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Agent</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Route</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Vehicle</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Order Status</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Delivery Status</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">POD</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Update</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Challan</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Invoice</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                        @foreach($deliveries as $delivery)
                            @php
                                $order = $delivery->order;
                                $packingStatus = $order?->status;
                                
                                $deliveryStatusColors = [
                                    'scheduled' => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-400',
                                    'in_transit' => 'bg-blue-light-100 text-blue-light-700 dark:bg-blue-light-500/20 dark:text-blue-light-400',
                                    'delivered' => 'bg-success-100 text-success-700 dark:bg-success-500/20 dark:text-success-400',
                                    'exception' => 'bg-error-100 text-error-700 dark:bg-error-500/20 dark:text-error-400',
                                ];
                                $deliveryStatusColor = $deliveryStatusColors[$delivery->status] ?? 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-400';
                                
                                $podStatusColor = $delivery->pod_photo ? 'bg-success-50 text-success-700 dark:bg-success-500/20 dark:text-success-400' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-400';
                            @endphp
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="px-4 py-3">
                                    @if($delivery->sequence)
                                        <span class="font-mono text-sm font-medium text-gray-900 dark:text-white">
                                            {{ $delivery->sequence }}
                                        </span>
                                    @else
                                        <span class="text-sm text-gray-500 dark:text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <span class="text-sm font-medium text-gray-900 dark:text-white">
                                        #{{ $delivery->order_id }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center">
                                        <div class="flex-shrink-0 h-8 w-8 rounded-full bg-brand-100 dark:bg-brand-500/20 flex items-center justify-center">
                                            <span class="text-xs font-medium text-brand-700 dark:text-brand-400">
                                                {{ substr($delivery->order->agent->name ?? '?', 0, 1) }}
                                            </span>
                                        </div>
                                        <div class="ml-3">
                                            <p class="text-sm font-medium text-gray-900 dark:text-white">
                                                {{ $delivery->order->agent->name ?? '—' }}
                                            </p>
                                            @if($delivery->order->agent->area)
                                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                                    {{ $delivery->order->agent->area }}
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    @if($delivery->route)
                                        <div>
                                            <p class="text-sm font-medium text-gray-900 dark:text-white">
                                                {{ $delivery->route->name }}
                                            </p>
                                            @if($delivery->route->zone)
                                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                                    {{ $delivery->route->zone }}
                                                </p>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-sm text-gray-500 dark:text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if($delivery->vehicle)
                                        <div>
                                            <p class="text-sm font-medium text-gray-900 dark:text-white">
                                                {{ $delivery->vehicle->name }}
                                            </p>
                                            @if($delivery->vehicle->license_plate)
                                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                                    {{ $delivery->vehicle->license_plate }}
                                                </p>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-sm text-gray-500 dark:text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-400">
                                        {{ $packingStatus ? ucfirst($packingStatus) : '—' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $deliveryStatusColor }}">
                                        {{ ucfirst(str_replace('_', ' ', $delivery->status)) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium {{ $podStatusColor }}">
                                        @if($delivery->pod_photo)
                                            <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            Uploaded
                                        @else
                                            <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                            Pending
                                        @endif
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <form action="{{ route('admin.deliveries.update', $delivery) }}" 
                                          method="POST" 
                                          class="flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <div class="relative">
                                            <select name="status"
                                                    class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                                @include('admin.logistics.partials.status-options', ['selected' => $delivery->status])
                                            </select>
                                        </div>
                                        <button type="submit" 
                                                class="erp-btn-action">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            Update
                                        </button>
                                    </form>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 align-middle">
                                    <x-admin.document-link type="delivery-challan" :id="$delivery->id" label="View" />
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 align-middle">
                                    @if($delivery->order?->invoice)
                                        <x-admin.document-link type="invoice" :id="$delivery->order->invoice->id" :label="$delivery->order->invoice->number" />
                                    @else
                                        <span class="text-xs text-gray-400">No invoice</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right align-middle">
                                    <x-admin.delivery-actions :delivery="$delivery" />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if(method_exists($deliveries, 'links'))
                <div class="border-t border-gray-100 px-6 py-4 dark:border-gray-800">
                    {{ $deliveries->links() }}
                </div>
            @endif
        </div>
    @else
        <!-- Empty State -->
        <div class="rounded-2xl border border-gray-200 bg-white p-12 text-center shadow-theme-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="mx-auto w-24 h-24 mb-4 text-gray-300 dark:text-gray-700">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" 
                          d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                </svg>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No deliveries scheduled</h3>
            <p class="text-gray-600 dark:text-gray-400 mb-6 max-w-md mx-auto">
                No deliveries have been scheduled yet. Schedule your first delivery to start tracking last-mile operations.
            </p>
            <a href="{{ route('admin.deliveries.create') }}" 
               class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-theme-sm hover:bg-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/50">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Schedule Delivery
            </a>
        </div>
    @endif
</div>
@endsection