@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-admin.page-header
        title="CRM master"
        subtitle="Districts, complaint categories, payment methods, and order types. Divisions stay the eight Bangladesh divisions. VAT stays on the product tax class."
        eyebrow="CRM"
        icon="default"
    />

    @if(session('status'))
        <div class="rounded-xl border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-300">{{ session('status') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-xl border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    <div class="grid gap-6 xl:grid-cols-2">
        @include('admin.crm.partials.master-names', [
            'title' => 'Districts',
            'hint' => 'Agents and clients pick from this list, so the district sales report can match them.',
            'kind' => 'district',
            'rows' => $districts,
            'placeholder' => 'e.g. Gazipur',
        ])
        @include('admin.crm.partials.master-names', [
            'title' => 'Complaint categories',
            'hint' => 'Status stays open, in progress, or resolved. Only the category is added here.',
            'kind' => 'complaint_category',
            'rows' => $categories,
            'placeholder' => 'e.g. Packaging',
        ])
    </div>

    <section class="erp-table-card">
        <div class="erp-table-card-header">
            <h2 class="erp-h3">Payment methods</h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Add a method such as Nagad. Tick “This is credit” when it should check the agent limit. Credit always does. Delete is available when no order uses the method.</p>
        </div>
        <form method="POST" action="{{ route('admin.crm-master.store') }}" class="grid gap-3 border-b border-gray-100 px-4 py-4 dark:border-gray-800">
            @csrf
            <input type="hidden" name="kind" value="payment_method">
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-500" for="payment_name">New method</label>
                <input id="payment_name" name="name" required class="erp-input w-full" placeholder="e.g. Nagad">
            </div>
            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                <input type="checkbox" name="is_credit" value="1">
                This is credit
            </label>
            <button type="submit" class="erp-btn-primary w-full">Add</button>
        </form>
        <div class="divide-y divide-gray-100 dark:divide-gray-800">
            @foreach($payments as $row)
                @php
                    $paymentOrders = $row->usageCount();
                    $canDeletePayment = $row->code !== 'credit' && $paymentOrders === 0;
                @endphp
                <article class="grid gap-4 px-4 py-4 lg:grid-cols-[14rem_1fr_auto] lg:items-center" x-data="{ editing: false }">
                    <form id="payment-{{ $row->id }}" method="POST" action="{{ route('admin.crm-master.update', $row) }}" class="hidden">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="kind" value="payment_method">
                    </form>
                    <div>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white" x-show="!editing">{{ $row->name }}</p>
                        <input form="payment-{{ $row->id }}" x-show="editing" x-cloak name="name" value="{{ $row->name }}" required class="erp-input w-full">
                        @if($row->code === 'credit')
                            <p class="mt-1 text-xs text-gray-500">This method stays on the list.</p>
                        @endif
                    </div>
                    <div>
                        <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300" x-show="!editing">
                            {{ $row->is_credit ? 'Checks the agent limit' : 'Does not check the limit' }}
                        </span>
                        <label class="flex items-center gap-2 text-sm" x-show="editing" x-cloak>
                            <input form="payment-{{ $row->id }}" type="hidden" name="is_credit" value="0">
                            <input form="payment-{{ $row->id }}" type="checkbox" name="is_credit" value="1" @checked($row->is_credit) @disabled($row->code === 'credit')>
                            This is credit
                        </label>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-3 lg:justify-end">
                        <p class="text-sm tabular-nums text-gray-500">{{ number_format($paymentOrders) }} orders</p>
                        <div class="flex gap-2">
                            <button type="button" class="erp-btn-action" x-show="!editing" @click="editing = true">Edit</button>
                            <button type="submit" form="payment-{{ $row->id }}" class="erp-btn-action" x-show="editing" x-cloak>Save</button>
                            <button type="button" class="erp-btn-action" x-show="editing" x-cloak @click="editing = false; document.getElementById('payment-{{ $row->id }}').reset()">Cancel</button>
                            <button type="submit" form="payment-delete-{{ $row->id }}" class="erp-btn-action-danger" @disabled(! $canDeletePayment) title="{{ $canDeletePayment ? 'Delete '.$row->name : ($row->code === 'credit' ? 'Credit stays on the list' : 'Used by '.$paymentOrders.' orders') }}">Delete</button>
                        </div>
                    </div>
                    <form id="payment-delete-{{ $row->id }}" method="POST" action="{{ route('admin.crm-master.destroy', $row) }}" class="hidden">
                        @csrf
                        @method('DELETE')
                    </form>
                </article>
            @endforeach
        </div>
    </section>

    <section class="erp-table-card">
        <div class="erp-table-card-header flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="erp-h3">Order types</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Edit the name and the four rules. Delete is available when no order uses the type. Return stays.</p>
            </div>
        </div>
        <form method="POST" action="{{ route('admin.crm-master.store') }}" class="grid gap-3 border-b border-gray-100 px-4 py-4 dark:border-gray-800 lg:grid-cols-[16rem_1fr_auto] lg:items-end">
            @csrf
            <input type="hidden" name="kind" value="order_type">
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-500" for="type_name">New type</label>
                <input id="type_name" name="name" required class="erp-input w-full" placeholder="e.g. Festival">
            </div>
            <div class="flex flex-wrap gap-x-4 gap-y-2 text-sm">
                <label class="flex items-center gap-2"><input type="checkbox" name="reserves_stock" value="1" checked> Reserves stock</label>
                <label class="flex items-center gap-2"><input type="checkbox" name="billable" value="1" checked> Billable</label>
                <label class="flex items-center gap-2"><input type="checkbox" name="earns_commission" value="1"> Earns commission</label>
                <label class="flex items-center gap-2"><input type="checkbox" name="counts_as_return" value="1"> Counts as a return</label>
            </div>
            <button type="submit" class="erp-btn-primary erp-btn--sm">Add</button>
        </form>
        <div class="divide-y divide-gray-100 dark:divide-gray-800">
            @foreach($orderTypes as $row)
                @php
                    $typeOrders = $row->usageCount();
                    $canDeleteType = $row->code !== 'return' && $typeOrders === 0;
                    $rules = array_filter([
                        $row->reserves_stock ? 'Reserves stock' : null,
                        $row->billable ? 'Billable' : null,
                        $row->earns_commission ? 'Earns commission' : null,
                        $row->counts_as_return ? 'Counts as a return' : null,
                    ]);
                @endphp
                <article class="grid gap-4 px-4 py-4 lg:grid-cols-[14rem_1fr_auto] lg:items-center" x-data="{ editing: false }">
                    <form id="type-{{ $row->id }}" method="POST" action="{{ route('admin.crm-master.update', $row) }}" class="hidden">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="kind" value="order_type">
                    </form>
                    <div>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white" x-show="!editing">{{ $row->name }}</p>
                        <input form="type-{{ $row->id }}" x-show="editing" x-cloak name="name" value="{{ $row->name }}" required class="erp-input w-full">
                        @if($row->code === 'return')
                            <p class="mt-1 text-xs text-gray-500">This type stays on the list.</p>
                        @endif
                    </div>
                    <div>
                        <div class="flex flex-wrap gap-1.5" x-show="!editing">
                            @forelse($rules as $rule)
                                <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ $rule }}</span>
                            @empty
                                <span class="text-xs text-gray-400">No rules</span>
                            @endforelse
                        </div>
                        <div class="grid gap-2 sm:grid-cols-2" x-show="editing" x-cloak>
                            <label class="flex items-center gap-2 text-sm"><input form="type-{{ $row->id }}" type="checkbox" name="reserves_stock" value="1" @checked($row->reserves_stock)> Reserves stock</label>
                            <label class="flex items-center gap-2 text-sm"><input form="type-{{ $row->id }}" type="checkbox" name="billable" value="1" @checked($row->billable)> Billable</label>
                            <label class="flex items-center gap-2 text-sm"><input form="type-{{ $row->id }}" type="checkbox" name="earns_commission" value="1" @checked($row->earns_commission)> Earns commission</label>
                            <label class="flex items-center gap-2 text-sm"><input form="type-{{ $row->id }}" type="checkbox" name="counts_as_return" value="1" @checked($row->counts_as_return) @disabled($row->code === 'return')> Counts as a return</label>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-3 lg:justify-end">
                        <p class="text-sm tabular-nums text-gray-500">{{ number_format($typeOrders) }} orders</p>
                        <div class="flex gap-2">
                            <button type="button" class="erp-btn-action" x-show="!editing" @click="editing = true">Edit</button>
                            <button type="submit" form="type-{{ $row->id }}" class="erp-btn-action" x-show="editing" x-cloak>Save</button>
                            <button type="button" class="erp-btn-action" x-show="editing" x-cloak @click="editing = false; document.getElementById('type-{{ $row->id }}').reset()">Cancel</button>
                            <button type="submit" form="type-delete-{{ $row->id }}" class="erp-btn-action-danger" @disabled(! $canDeleteType) title="{{ $canDeleteType ? 'Delete '.$row->name : ($row->code === 'return' ? 'Return stays on the list' : 'Used by '.$typeOrders.' orders') }}">Delete</button>
                        </div>
                    </div>
                    <form id="type-delete-{{ $row->id }}" method="POST" action="{{ route('admin.crm-master.destroy', $row) }}" class="hidden">
                        @csrf
                        @method('DELETE')
                    </form>
                </article>
            @endforeach
        </div>
    </section>
</div>
@endsection
