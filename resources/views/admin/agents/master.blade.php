@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-admin.page-header
        title="Agent master"
        subtitle="Categories, zones, areas, and KYC document types. The agent number is built from the zone and area when an agent is saved."
        eyebrow="Agent List"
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

    <section class="erp-table-card">
        <div class="erp-table-card-header">
            <h2 class="erp-h3">Categories</h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Distributor, then dealer, then sub-dealer. A category that already has agents cannot be deleted. A new name such as Wholesaler can be added here.</p>
        </div>
        <form method="POST" action="{{ route('admin.agent-master.store') }}" class="grid gap-3 border-b border-gray-100 px-4 py-4 dark:border-gray-800">
            @csrf
            <input type="hidden" name="kind" value="category">
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-500" for="category_name">New category</label>
                <input id="category_name" name="name" required class="erp-input w-full" placeholder="e.g. Wholesaler">
            </div>
            <div class="flex flex-wrap gap-x-4 gap-y-2 text-sm text-gray-700 dark:text-gray-300">
                <label class="flex items-center gap-2"><input type="checkbox" name="can_have_children" value="1" checked> Can have agents under it</label>
                <label class="flex items-center gap-2"><input type="checkbox" name="earns_commission" value="1" checked> Earns commission</label>
                <label class="flex items-center gap-2"><input type="checkbox" name="allows_credit" value="1" checked> Can use a credit limit</label>
            </div>
            <button type="submit" class="erp-btn-primary w-full sm:w-auto">Add</button>
        </form>
        <div class="divide-y divide-gray-100 dark:divide-gray-800">
            @foreach($categories as $row)
                @php
                    $used = $row->usageCount();
                    $rules = array_filter([
                        $row->can_have_children ? 'Can have agents under it' : null,
                        $row->earns_commission ? 'Earns commission' : null,
                        $row->allows_credit ? 'Can use a credit limit' : null,
                    ]);
                @endphp
                <article class="grid gap-4 px-4 py-4 lg:grid-cols-[14rem_1fr_auto] lg:items-center" x-data="{ editing: false }">
                    <form id="category-{{ $row->id }}" method="POST" action="{{ route('admin.agent-master.update', $row) }}" class="hidden">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="kind" value="category">
                    </form>
                    <div>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white" x-show="!editing">{{ $row->name }}</p>
                        <input form="category-{{ $row->id }}" x-show="editing" x-cloak name="name" value="{{ $row->name }}" required class="erp-input w-full">
                        <p class="mt-1 text-xs text-gray-500">{{ $row->code }}</p>
                    </div>
                    <div>
                        <div class="flex flex-wrap gap-2" x-show="!editing">
                            @forelse($rules as $rule)
                                <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ $rule }}</span>
                            @empty
                                <span class="text-xs text-gray-500">No extra rules</span>
                            @endforelse
                        </div>
                        <div class="flex flex-wrap gap-x-4 gap-y-2 text-sm" x-show="editing" x-cloak>
                            <label class="flex items-center gap-2"><input form="category-{{ $row->id }}" type="checkbox" name="can_have_children" value="1" @checked($row->can_have_children)> Can have agents under it</label>
                            <label class="flex items-center gap-2"><input form="category-{{ $row->id }}" type="checkbox" name="earns_commission" value="1" @checked($row->earns_commission)> Earns commission</label>
                            <label class="flex items-center gap-2"><input form="category-{{ $row->id }}" type="checkbox" name="allows_credit" value="1" @checked($row->allows_credit)> Can use a credit limit</label>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-3 lg:justify-end">
                        <p class="text-sm tabular-nums text-gray-500">{{ number_format($used) }} agents</p>
                        <div class="flex gap-2">
                            <button type="button" class="erp-btn-action" x-show="!editing" @click="editing = true">Edit</button>
                            <button type="submit" form="category-{{ $row->id }}" class="erp-btn-action" x-show="editing" x-cloak>Save</button>
                            <button type="button" class="erp-btn-action" x-show="editing" x-cloak @click="editing = false; document.getElementById('category-{{ $row->id }}').reset()">Cancel</button>
                            <button type="submit" form="category-delete-{{ $row->id }}" class="erp-btn-action-danger" @disabled($used > 0)>Delete</button>
                        </div>
                    </div>
                    <form id="category-delete-{{ $row->id }}" method="POST" action="{{ route('admin.agent-master.destroy', $row) }}" class="hidden">
                        @csrf
                        @method('DELETE')
                    </form>
                </article>
            @endforeach
        </div>
    </section>

    <div class="grid gap-6 xl:grid-cols-2">
        @include('admin.agents.partials.master-names', [
            'title' => 'Zones',
            'hint' => 'The zone code is the first part of the agent number. Renaming a zone updates the agents that use it. The agent number stays the same.',
            'kind' => 'zone',
            'rows' => $zones,
            'placeholder' => 'e.g. Dhaka North',
        ])
        @include('admin.agents.partials.master-names', [
            'title' => 'Areas',
            'hint' => 'The area code is the second part of the agent number. An area that already has agents cannot be deleted.',
            'kind' => 'area',
            'rows' => $areas,
            'placeholder' => 'e.g. Mirpur',
        ])
    </div>

    <section id="kyc" class="erp-table-card">
        <div class="erp-table-card-header">
            <h2 class="erp-h3">KYC document types</h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">NID, trade licence, BIN, TIN, and any other document an agent can upload. A type that is already on an agent cannot be deleted.</p>
        </div>
        <form method="POST" action="{{ route('admin.kyc-document-types.store') }}" class="flex gap-2 border-b border-gray-100 px-4 py-4 dark:border-gray-800">
            @csrf
            <input name="name" required class="erp-input w-full" placeholder="e.g. VAT certificate">
            <button type="submit" class="erp-btn-primary erp-btn--sm shrink-0">Add</button>
        </form>
        <div class="erp-table-wrap">
            <table class="erp-table w-full">
                <thead>
                    <tr>
                        <th>Document type</th>
                        <th class="is-right">Used</th>
                        <th class="is-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($documentTypes as $type)
                        @php $used = $type->usageCount(); @endphp
                        <tr>
                            <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-white">{{ $type->name }}</td>
                            <td class="is-right px-4 py-3 text-sm font-semibold tabular-nums">{{ number_format($used) }}</td>
                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="{{ route('admin.kyc-document-types.destroy', $type) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="erp-btn-action-danger" @disabled($used > 0)>Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-4 py-8 text-center text-sm text-gray-500">None yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
