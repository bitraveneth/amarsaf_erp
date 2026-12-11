@extends('layouts.app')

@section('content')
<div class="erp-order-page erp-order-page--index">
    <x-admin.order-toolbar
        title="Edit {{ $client->name }}"
        subtitle="Update the buyer details used on orders and delivery."
        :back-url="route('admin.clients.show', $client)"
        back-label="Client"
    />

    <div class="mx-auto max-w-3xl">
        @include('admin.clients.partials.form', [
            'client' => $client,
            'action' => route('admin.clients.update', $client),
            'method' => 'PATCH',
            'next' => null,
            'submitLabel' => 'Save changes',
        ])
    </div>
</div>
@endsection
