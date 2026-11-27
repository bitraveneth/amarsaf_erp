{{-- LOCAL-PENDING-PUSH: chart-wide COA opening balances (all ledgers except expense). Keep on next push. --}}
@extends('layouts.app')

@section('content')
@php
    $ccy = $currencyCode ?? config('app.currency', 'BDT');
    $typeLabels = [
        'asset' => 'Assets',
        'liability' => 'Liabilities',
        'equity' => 'Equity',
        'income' => 'Income',
    ];
    $typeOrder = ['asset', 'liability', 'equity', 'income'];
@endphp

<div class="erp-page">
    <x-admin.page-header
        title="Opening balances"
        subtitle="All postable ledgers except expense ({{ $grouped->sum(fn ($rows) => $rows->count()) }} accounts). Groups are not listed — only ledgers can hold a balance."
    >
        <x-slot:actions>
            <a href="{{ route('admin.accounts.index') }}" class="erp-btn-secondary">Back to chart</a>
            <button type="submit" form="opening-balances-form" class="erp-btn-primary">Save opening balances</button>
        </x-slot:actions>
    </x-admin.page-header>

    @if(session('status'))
        <div class="rounded-xl border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-800 dark:border-success-900/40 dark:bg-success-950/30 dark:text-success-300">
            {{ session('status') }}
        </div>
    @endif

    @error('opening')
        <div class="rounded-xl border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700 dark:border-error-900/40 dark:bg-error-950/30 dark:text-error-300">
            {{ $message }}
        </div>
    @enderror

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-admin.stat-card label="As of" :value="$asOf" />
        <x-admin.stat-card label="Opening debits" :value="number_format($totalDebit, 2).' '.$ccy" tone="success" />
        <x-admin.stat-card label="Opening credits" :value="number_format($totalCredit, 2).' '.$ccy" />
    </div>

    @if(abs($difference) >= 0.01)
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-900/40 dark:bg-amber-950/30 dark:text-amber-200">
            Debits and credits differ by <span class="font-semibold">{{ number_format(abs($difference), 2) }} {{ $ccy }}</span>
            ({{ $difference > 0 ? 'more debit' : 'more credit' }}).
            Each line still posts balanced against Retained Earnings — this summary is only a check of natural opening totals.
        </div>
    @endif

    <form id="opening-balances-form" method="POST" action="{{ route('admin.accounts.opening-balances.save') }}" class="space-y-6">
        @csrf

        @foreach($typeOrder as $type)
            @php $rows = $grouped->get($type, collect()); @endphp
            @continue($rows->isEmpty())

            <div class="erp-table-card">
                <div class="erp-table-card-header">
                    <h2 class="erp-h3">{{ $typeLabels[$type] ?? ucfirst($type) }}</h2>
                    <p class="erp-caption">
                        {{ $rows->count() }} ledgers · normal side
                        {{ ($rows->first()['side'] ?? 'debit') === 'debit' ? 'Debit' : 'Credit' }}
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="border-b border-gray-100 bg-gray-50/80 text-left text-xs uppercase tracking-wide text-gray-500 dark:border-gray-800 dark:bg-gray-900/50 dark:text-gray-400">
                            <tr>
                                <th class="px-4 py-3 font-medium">Code</th>
                                <th class="px-4 py-3 font-medium">Ledger</th>
                                <th class="px-4 py-3 font-medium">Side</th>
                                <th class="px-4 py-3 font-medium text-right">Opening amount ({{ $ccy }})</th>
                                <th class="px-4 py-3 font-medium">History</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach($rows as $row)
                                @php $account = $row['account']; @endphp
                                <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-900/40">
                                    <td class="px-4 py-3 font-mono text-xs text-gray-600 dark:text-gray-400">{{ $account->code }}</td>
                                    <td class="px-4 py-3 text-gray-900 dark:text-white">{{ $account->name }}</td>
                                    <td class="px-4 py-3 capitalize text-gray-500 dark:text-gray-400">{{ $row['side'] }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <input
                                            type="number"
                                            name="opening[{{ $account->id }}]"
                                            value="{{ old('opening.'.$account->id, $row['amount'] > 0 ? number_format($row['amount'], 2, '.', '') : '') }}"
                                            min="0"
                                            step="0.01"
                                            placeholder="0.00"
                                            class="ml-auto w-40 rounded-lg border border-gray-200 bg-white px-3 py-2 text-right text-sm tabular-nums focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                        />
                                    </td>
                                    <td class="px-4 py-3 text-xs text-gray-500 dark:text-gray-400">
                                        @if($row['journal_number'])
                                            {{ $row['journal_number'] }}
                                            @if($row['date'])
                                                · {{ $row['date'] }}
                                            @endif
                                        @else
                                            —
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach

        <div class="flex items-center justify-end gap-3 border-t border-gray-100 pt-4 dark:border-gray-800">
            <a href="{{ route('admin.accounts.index') }}" class="erp-btn-secondary">Cancel</a>
            <button type="submit" class="erp-btn-primary">Save opening balances</button>
        </div>
    </form>

    <x-admin.quick-guide
        title="How opening balances work"
        lead="Use this when you migrate opening figures from previous books into Saf ERP."
        :steps="[
            ['title' => 'Fill what you have', 'body' => 'Enter amounts only where the ledger already had a balance. Leave the rest empty.'],
            ['title' => 'Save the sheet', 'body' => 'Each amount posts as a balanced opening voucher against Retained Earnings.'],
            ['title' => 'Confirm in reports', 'body' => 'Check Trial balance or General ledger — openings show before period activity.'],
        ]"
        :examples="[
            [
                'eyebrow' => 'Not listed',
                'title' => 'Expense & groups',
                'bullets' => [
                    'Expense ledgers never take an opening balance here',
                    'Only postable ledgers appear — groups are skipped',
                    'You can still set one ledger quickly from its edit page',
                ],
            ],
        ]"
        note="Blank or 0 + Save removes that ledger’s opening voucher."
        :open="false"
    />
</div>
@endsection
