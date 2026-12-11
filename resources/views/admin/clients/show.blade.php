@extends('layouts.app')

@section('content')
@php
    $statusColors = [
        'draft' => 'neutral', 'confirmed' => 'success', 'picked' => 'brand', 'packed' => 'brand',
        'dispatched' => 'brand', 'delivered' => 'success', 'cancelled' => 'neutral',
    ];
    $statusLabels = [
        'draft' => 'Draft', 'confirmed' => 'Confirmed', 'picked' => 'Picked', 'packed' => 'Packed',
        'dispatched' => 'Dispatched', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled',
    ];
    $totalOrders = $orders instanceof \Illuminate\Pagination\LengthAwarePaginator ? $orders->total() : $orders->count();
@endphp
<div class="erp-order-page erp-order-page--index">
    <x-admin.order-toolbar
        :title="$client->name"
        :subtitle="$client->typeLabel().' · '.($client->addressLine() ?: 'No address yet')"
        :back-url="route('admin.clients.index')"
        back-label="Clients"
    >
        <x-slot:actions>
            <a href="{{ route('admin.clients.edit', $client) }}" class="erp-order-btn">Edit</a>
            <a href="{{ route('admin.orders.create', ['buyer' => 'client', 'client_id' => $client->id]) }}" class="erp-order-btn erp-order-btn--primary">
                New order
            </a>
        </x-slot:actions>
    </x-admin.order-toolbar>

    @if(session('status'))
        <div class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200">
            {{ session('status') }}
        </div>
    @endif

    <div class="erp-po-index-stats">
        <div class="erp-po-index-stat">
            <div class="erp-po-index-stat__head"><span class="erp-po-index-stat__label">Orders placed</span></div>
            <p class="erp-po-index-stat__value">{{ number_format($orderCount) }}</p>
            <p class="erp-po-index-stat__hint">Every order for this client</p>
        </div>
        <div class="erp-po-index-stat">
            <div class="erp-po-index-stat__head"><span class="erp-po-index-stat__label">Open orders</span></div>
            <p class="erp-po-index-stat__value">{{ number_format($openOrders) }}</p>
            <p class="erp-po-index-stat__hint">Not delivered yet</p>
        </div>
        <div class="erp-po-index-stat">
            <div class="erp-po-index-stat__head"><span class="erp-po-index-stat__label">Payment due</span></div>
            <p class="erp-po-index-stat__value">{{ $currencyCode }} {{ number_format($amountDue, 0) }}</p>
            <p class="erp-po-index-stat__hint">{{ number_format($dueInvoices) }} invoice{{ $dueInvoices === 1 ? '' : 's' }} still open</p>
        </div>
        <div class="erp-po-index-stat">
            <div class="erp-po-index-stat__head"><span class="erp-po-index-stat__label">Contact</span></div>
            <p class="erp-po-index-stat__value text-base">{{ $client->phone ?: '—' }}</p>
            <p class="erp-po-index-stat__hint">{{ $client->email ?: ($client->contact_name ?: 'No email') }}</p>
        </div>
    </div>

    <div class="erp-order-list-card erp-po-index-table-card">
        <div class="erp-po-index-table-card__head">
            <div>
                <h2 class="erp-po-index-table-card__title">Order history</h2>
                <p class="erp-po-index-table-card__desc">Each order, its delivery, and whether the invoice is still due.</p>
            </div>
            @if($totalOrders > 0)
                <span class="erp-po-index-table-card__badge">{{ $orders->count() }} of {{ number_format($totalOrders) }}</span>
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="erp-order-list-table erp-so-index-table">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Type</th>
                        <th>Delivery</th>
                        <th>Status</th>
                        <th class="is-right">Total</th>
                        <th>Payment</th>
                        <th>Invoice</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        @php
                            $tone = $statusColors[$order->status] ?? 'neutral';
                            $due = $order->invoice ? (float) $order->invoice->outstanding : null;
                        @endphp
                        <tr>
                            <td>
                                <div class="erp-po-index-supplier">
                                    <span class="erp-po-index-supplier__avatar">#</span>
                                    <div>
                                        <a href="{{ route('admin.orders.show', $order) }}" class="erp-po-index-supplier__name">#{{ $order->id }}</a>
                                        <p class="erp-po-index-po-meta">{{ $order->created_at?->format('d M Y') }}</p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span @class(['erp-po-status', 'erp-po-status--warning' => $order->isReturnOrder(), 'erp-po-status--neutral' => ! $order->isReturnOrder()])>
                                    {{ \App\Models\SalesMasterOption::label(\App\Models\SalesMasterOption::ORDER_TYPE, $order->order_type) }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap">
                                @if($order->delivery_date)
                                    <span class="font-medium text-gray-900 dark:text-white">{{ $order->delivery_date->format('d M Y') }}</span>
                                    <p class="erp-po-index-po-meta">{{ $order->delivery_date->diffForHumans() }}</p>
                                @else
                                    <span class="text-gray-400">TBD</span>
                                @endif
                            </td>
                            <td>
                                <span class="erp-po-status erp-po-status--{{ $tone }}">{{ $statusLabels[$order->status] ?? ucfirst($order->status) }}</span>
                            </td>
                            <td class="is-right whitespace-nowrap">{{ $currencyCode }} {{ number_format($order->total, 2) }}</td>
                            <td class="whitespace-nowrap">
                                @if(! $order->invoice)
                                    <span class="text-xs text-gray-400">No invoice</span>
                                @elseif($due > 0.01)
                                    <span class="erp-po-status erp-po-status--warning">Due {{ number_format($due, 0) }}</span>
                                @else
                                    <span class="erp-po-status erp-po-status--success">Paid</span>
                                @endif
                            </td>
                            <td>
                                @if($order->invoice)
                                    <x-admin.document-link type="invoice" :id="$order->invoice->id" :label="$order->invoice->number" />
                                @else
                                    <span class="text-xs text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-right">
                                <x-admin.action-group class="flex-nowrap" style="flex-wrap: nowrap; justify-content: flex-end;">
                                    <x-admin.document-link type="sales-order" :id="$order->id" label="Order" />
                                    <x-admin.action-view :href="route('admin.orders.show', $order)" />
                                </x-admin.action-group>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="!px-6 !py-16 text-center">
                                <p class="text-base font-semibold text-gray-900 dark:text-white">No orders yet</p>
                                <a href="{{ route('admin.orders.create', ['buyer' => 'client', 'client_id' => $client->id]) }}" class="erp-order-btn erp-order-btn--brand mt-5">New order</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($orders->hasPages())
            <div class="border-t border-gray-100 px-5 py-4 dark:border-gray-800">{{ $orders->links() }}</div>
        @endif
    </div>
</div>
@endsection
