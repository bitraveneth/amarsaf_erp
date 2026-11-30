@extends('layouts.app')

@section('content')
@php
    $typeLabels = [
        'asset' => 'Assets',
        'liability' => 'Liabilities',
        'equity' => 'Equity',
        'income' => 'Income',
        'expense' => 'Expenses',
    ];

    $isBalanceView = $viewMode === 'balance';
    $structureQuery = array_filter(['view' => 'structure', 'type' => $selectedType, 'root' => $selectedRoot]);
    $balanceQuery = array_filter(array_merge(['view' => 'balance', 'type' => $selectedType, 'root' => $selectedRoot], [
        'range' => $range,
        'from' => $from->toDateString(),
        'to' => $to->toDateString(),
    ]));
@endphp

<div class="erp-page">
    <x-admin.page-header
        title="Chart of accounts"
        :subtitle="$isBalanceView
            ? 'Closing and period balances. Only ledger rows accept postings.'
            : 'Account hierarchy. Switch to Balances to see amounts.'"
    >
        <x-slot:actions>
            <a href="{{ route('admin.accounts.index', $structureQuery) }}" class="{{ $isBalanceView ? 'erp-btn-secondary' : 'erp-btn-primary' }}">Structure</a>
            <a href="{{ route('admin.accounts.index', $balanceQuery) }}" class="{{ $isBalanceView ? 'erp-btn-primary' : 'erp-btn-secondary' }}">Balances</a>
            @include('admin.finance.partials.accounts-page-export', [
                'module' => $isBalanceView ? 'coa-balance' : 'coa-structure',
                'label' => '',
                'exportQuery' => $filterQuery,
            ])
            {{-- LOCAL-PENDING-PUSH: link to chart-wide opening balances — keep on next push. --}}
            <a href="{{ route('admin.accounts.opening-balances') }}" class="erp-btn-secondary">Opening balances</a>
            <a href="{{ route('admin.accounts.create') }}" class="erp-btn-primary">Add account</a>
            @if($isBalanceView)
                <x-dashboard.period-filter
                    variant="compact"
                    :action="route('admin.accounts.index')"
                    :range="$range"
                    :from="$from->toDateString()"
                    :to="$to->toDateString()"
                    :range-options="$rangeOptions"
                    :period-label="$periodLabel"
                />
            @endif
        </x-slot:actions>
    </x-admin.page-header>

    @if(!$isBalanceView)
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-admin.stat-card label="Accounts" :value="number_format($stats['total'])" />
            <x-admin.stat-card label="Groups" :value="number_format($stats['groups'])" />
            <x-admin.stat-card label="Ledgers" :value="number_format($stats['ledgers'])" tone="success" />
        </div>
    @endif

    @include('admin.finance.partials.accounts-type-cards')

    <div
        class="coa-tree {{ $isBalanceView ? 'coa-tree--balances' : 'coa-tree--structure' }}"
        x-data="{
            expanded: {},
            groupIds: @js($groupIds ?? []),
            toggle(id) { this.expanded[id] = !this.expanded[id]; },
            isExpanded(id) { return !!this.expanded[id]; },
            isVisible(ancestorIds) {
                return !ancestorIds?.length || ancestorIds.every(id => this.expanded[id]);
            },
            expandAll() { this.groupIds.forEach(id => { this.expanded[id] = true; }); },
            collapseAll() { this.expanded = {}; },
        }"
    >
        <div class="coa-tree__header">
            <div class="coa-tree__heading">
                <h2 class="coa-tree__title">Account ledger tree</h2>
                <p class="coa-tree__subtitle">
                    @if($isBalanceView)
                        Code, name, type, and closing or period balance for the selected range.
                    @else
                        Hierarchy only — switch to Balances to see amounts.
                    @endif
                </p>
            </div>
            <div class="coa-tree__controls" role="group" aria-label="Tree controls">
                <button type="button" class="coa-tree__ctrl" @click="expandAll()">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                    Expand all
                </button>
                <button type="button" class="coa-tree__ctrl" @click="collapseAll()">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" /></svg>
                    Collapse all
                </button>
            </div>
        </div>

        <div class="coa-tree__cols {{ $isBalanceView ? 'has-balance' : '' }}" aria-hidden="true">
            <span>Code</span>
            <span>Account name</span>
            <span>Type</span>
            @if($isBalanceView)
                <span class="is-right">Balance</span>
            @endif
            <span class="is-right">Actions</span>
        </div>

        <div class="coa-tree__body">
            @forelse($roots as $root)
                @include('admin.finance.partials.accounts-tree', [
                    'nodes' => collect([$root]),
                    'showBalance' => $isBalanceView,
                ])
            @empty
                <div class="coa-tree__empty">No accounts match this filter.</div>
            @endforelse
        </div>
    </div>

    <x-admin.quick-guide
        title="How the chart of accounts works"
        lead="Groups organise the tree. Only ledger (non-group) accounts can be posted to by journals and documents."
        :steps="[
            ['title' => 'Structure vs Balances', 'body' => 'Structure shows hierarchy. Balances shows amounts for the selected period.'],
            ['title' => 'Filter by type', 'body' => 'Assets, liabilities, equity, income, expense — or a report root.'],
            ['title' => 'Add account', 'body' => 'Create a group or a postable ledger under the right parent.'],
            ['title' => 'Expand the tree', 'body' => 'Open groups to reach ledgers like Bank – BRAC or Trade debtors.'],
        ]"
        :examples="[
            [
                'eyebrow' => 'Remember',
                'title' => 'Where amounts come from',
                'bullets' => [
                    'Balances are from posted journal lines',
                    'Expenses, invoices, bills, and payroll post into these ledgers',
                    'Manual journals are for openings and rare adjustments',
                ],
            ],
        ]"
        note="Do not post to group accounts. If AccountResolver cannot find a slug, check the ledger slug on the account."
        :open="false"
    />
</div>
@endsection
