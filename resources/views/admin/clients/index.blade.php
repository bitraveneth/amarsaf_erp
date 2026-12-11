@extends('layouts.app')

@section('content')
@php
    $totalClients = $clients instanceof \Illuminate\Pagination\LengthAwarePaginator ? $clients->total() : $clients->count();
@endphp
<div class="erp-order-page erp-order-page--index">
    <x-admin.order-toolbar
        title="Clients"
        subtitle="People and companies the factory sells to directly."
        :back-url="route('admin.dashboard')"
        back-label="Dashboard"
    >
        <x-slot:actions>
            <a href="{{ route('admin.clients.create') }}" class="erp-order-btn erp-order-btn--primary">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Add client
            </a>
        </x-slot:actions>
    </x-admin.order-toolbar>

    <form method="GET" class="mb-5 flex max-w-xl gap-2">
        <input type="search" name="q" value="{{ $search }}" placeholder="Name, phone, email, district" class="erp-input w-full">
        <button type="submit" class="erp-btn-secondary">Search</button>
    </form>

    <div class="erp-order-list-card erp-po-index-table-card">
        <div class="erp-po-index-table-card__head">
            <div>
                <h2 class="erp-po-index-table-card__title">All clients</h2>
                <p class="erp-po-index-table-card__desc">Open a client to see orders and what is still unpaid.</p>
            </div>
            @if($totalClients > 0)
                <span class="erp-po-index-table-card__badge">{{ $clients->count() }} of {{ number_format($totalClients) }}</span>
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="erp-order-list-table erp-so-index-table">
                <thead>
                    <tr>
                        <th>Client</th>
                        <th>Type</th>
                        <th>Phone</th>
                        <th>Place</th>
                        <th class="is-right">Orders</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($clients as $client)
                        @php $initial = strtoupper(substr(trim($client->name), 0, 1)) ?: '?'; @endphp
                        <tr>
                            <td>
                                <div class="erp-po-index-supplier">
                                    <span class="erp-po-index-supplier__avatar">{{ $initial }}</span>
                                    <div>
                                        <a href="{{ route('admin.clients.show', $client) }}" class="erp-po-index-supplier__name hover:text-brand-600 dark:hover:text-brand-400">{{ $client->name }}</a>
                                        <p class="erp-po-index-po-meta">{{ $client->email ?: ($client->contact_name ?: 'No email') }}</p>
                                    </div>
                                </div>
                            </td>
                            <td><span class="erp-po-status erp-po-status--neutral">{{ $client->typeLabel() }}</span></td>
                            <td class="whitespace-nowrap">{{ $client->phone ?: '—' }}</td>
                            <td>{{ collect([$client->district, $client->division])->filter()->implode(', ') ?: '—' }}</td>
                            <td class="is-right">{{ number_format($client->orders_count) }}</td>
                            <td class="whitespace-nowrap text-right">
                                <x-admin.action-group class="flex-nowrap" style="flex-wrap: nowrap; justify-content: flex-end;">
                                    <x-admin.action-view :href="route('admin.clients.show', $client)" />
                                    <x-admin.action-edit :href="route('admin.clients.edit', $client)" />
                                </x-admin.action-group>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="!px-6 !py-16 text-center">
                                <p class="text-base font-semibold text-gray-900 dark:text-white">No clients yet</p>
                                <a href="{{ route('admin.clients.create') }}" class="erp-order-btn erp-order-btn--brand mt-5">Add client</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($clients->hasPages())
            <div class="border-t border-gray-100 px-5 py-4 dark:border-gray-800">{{ $clients->links() }}</div>
        @endif
    </div>
</div>
@endsection
