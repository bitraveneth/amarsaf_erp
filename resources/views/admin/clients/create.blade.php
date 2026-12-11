@extends('layouts.app')

@section('content')
<div class="erp-order-page erp-order-page--index">
    <x-admin.order-toolbar
        title="Add client"
        subtitle="A direct buyer. Use Company when the buyer is a business."
        :back-url="($next ?? null) === 'order' ? route('admin.orders.create') : route('admin.clients.index')"
        back-label="{{ ($next ?? null) === 'order' ? 'Order' : 'Clients' }}"
    />

    <div class="mx-auto max-w-3xl">
        @include('admin.clients.partials.form', [
            'client' => $client,
            'action' => route('admin.clients.store'),
            'method' => 'POST',
            'next' => $next,
            'submitLabel' => ($next ?? null) === 'order' ? 'Save and continue the order' : 'Save client',
        ])
    </div>
</div>
@endsection
