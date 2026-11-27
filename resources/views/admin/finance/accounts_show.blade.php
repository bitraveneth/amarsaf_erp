{{-- LOCAL-PENDING-PUSH: redesigned COA account show + opening history — keep on next push. --}}
@extends('layouts.app')

@section('content')
@php
    $ccy = $currencyCode ?? config('app.currency', 'BDT');
    $typeTone = [
        'asset' => 'text-success-700 bg-success-50 dark:text-success-300 dark:bg-success-950/40',
        'liability' => 'text-orange-700 bg-orange-50 dark:text-orange-300 dark:bg-orange-950/40',
        'equity' => 'text-brand-700 bg-brand-50 dark:text-brand-300 dark:bg-brand-950/40',
        'income' => 'text-sky-700 bg-sky-50 dark:text-sky-300 dark:bg-sky-950/40',
        'expense' => 'text-purple-700 bg-purple-50 dark:text-purple-300 dark:bg-purple-950/40',
    ][$account->type] ?? 'text-gray-700 bg-gray-50 dark:text-gray-300 dark:bg-gray-800';
@endphp

<div class="erp-page">
    <x-admin.page-header
        :title="$account->name"
        :subtitle="$account->breadcrumb()"
        :eyebrow="$account->code"
    >
        <x-slot:actions>
            <a href="{{ route('admin.accounts.index') }}" class="erp-btn-secondary">Back to chart</a>
            @if($account->is_group)
                <a href="{{ route('admin.accounts.create', ['parent_id' => $account->id]) }}" class="erp-btn-secondary">Add child</a>
            @elseif($canSetOpeningBalance ?? false)
                <a href="{{ route('admin.accounts.opening-balances') }}" class="erp-btn-secondary">Opening balances</a>
            @endif
            <a href="{{ route('admin.accounts.edit', $account) }}" class="erp-btn-primary">Edit account</a>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="flex flex-wrap items-center gap-2">
        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-medium {{ $typeTone }}">
            {{ ucfirst($account->type) }}
        </span>
        <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">
            {{ $account->is_group ? 'Group' : 'Ledger' }}
        </span>
        <span @class([
            'inline-flex items-center rounded-full px-3 py-1 text-xs font-medium',
            'bg-success-50 text-success-700 dark:bg-success-950/40 dark:text-success-300' => $account->is_active,
            'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400' => ! $account->is_active,
        ])>
            {{ $account->is_active ? 'Active' : 'Inactive' }}
        </span>
        @if($account->isPostable())
            <span class="inline-flex items-center rounded-full bg-brand-50 px-3 py-1 text-xs font-medium text-brand-700 dark:bg-brand-950/40 dark:text-brand-300">
                Postable
            </span>
        @endif
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-admin.stat-card label="Debits" :value="number_format($balance['debit'], 2).' '.$ccy" />
        <x-admin.stat-card label="Credits" :value="number_format($balance['credit'], 2).' '.$ccy" />
        <x-admin.stat-card label="Net balance" :value="number_format($balance['balance'], 2).' '.$ccy" tone="success" />
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
        <div class="erp-table-card">
            <div class="erp-table-card-header">
                <h2 class="erp-h3">Account details</h2>
                <p class="erp-caption">Structure and posting identity for this {{ $account->is_group ? 'group' : 'ledger' }}.</p>
            </div>
            <div class="grid gap-5 px-5 py-5 sm:grid-cols-2">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Parent</p>
                    <p class="mt-1.5 text-sm text-gray-900 dark:text-white">
                        @if($account->parent)
                            <a href="{{ route('admin.accounts.show', $account->parent) }}" class="erp-link">
                                {{ $account->parent->code }} — {{ $account->parent->name }}
                            </a>
                        @else
                            Root level
                        @endif
                    </p>
                </div>
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Report section</p>
                    <p class="mt-1.5 text-sm capitalize text-gray-900 dark:text-white">{{ $account->report_root ?: '—' }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Slug</p>
                    <p class="mt-1.5 font-mono text-sm text-gray-900 dark:text-white">{{ $account->slug ?: '—' }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Level</p>
                    <p class="mt-1.5 text-sm text-gray-900 dark:text-white">{{ $account->level }}</p>
                </div>
                <div class="sm:col-span-2">
                    <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Path</p>
                    <p class="mt-1.5 font-mono text-xs text-gray-600 dark:text-gray-400">{{ $account->path ?: '—' }}</p>
                </div>
            </div>
        </div>

        <div class="erp-table-card">
            <div class="erp-table-card-header">
                <h2 class="erp-h3">Activity</h2>
                <p class="erp-caption">Posted lines linked to this account.</p>
            </div>
            <div class="grid grid-cols-2 gap-4 px-5 py-5">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Journal lines</p>
                    <p class="mt-1.5 text-2xl font-semibold tabular-nums text-gray-900 dark:text-white">{{ number_format($journalLineCount) }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Legacy lines</p>
                    <p class="mt-1.5 text-2xl font-semibold tabular-nums text-gray-900 dark:text-white">{{ number_format($legacyLineCount) }}</p>
                </div>
            </div>
            @if(! $account->is_group)
                <div class="border-t border-gray-100 px-5 py-4 dark:border-gray-800">
                    <a href="{{ route('admin.reports.general-ledger', ['account_id' => $account->id]) }}" class="erp-link text-sm">
                        Open general ledger →
                    </a>
                </div>
            @endif
        </div>
    </div>

    @if($canSetOpeningBalance ?? false)
        <div class="erp-table-card">
            <div class="erp-table-card-header flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="erp-h3">Opening balance</h2>
                    <p class="erp-caption">
                        Carry-forward amount for this ledger, with voucher history when amounts change.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('admin.accounts.edit', $account) }}" class="erp-btn-secondary !px-3 !py-1.5 !text-sm">Set amount</a>
                    <a href="{{ route('admin.accounts.opening-balances') }}" class="erp-btn-secondary !px-3 !py-1.5 !text-sm">All ledgers</a>
                </div>
            </div>

            <div class="grid gap-4 border-b border-gray-100 px-5 py-5 sm:grid-cols-3 dark:border-gray-800">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Current opening</p>
                    <p class="mt-1.5 text-xl font-semibold tabular-nums text-gray-900 dark:text-white">
                        @if($openingBalance)
                            {{ number_format((float) $openingBalance['amount'], 2) }} {{ $ccy }}
                        @else
                            —
                        @endif
                    </p>
                </div>
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">As of</p>
                    <p class="mt-1.5 text-sm text-gray-900 dark:text-white">{{ $openingBalance['date'] ?? 'Not set' }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Voucher</p>
                    <p class="mt-1.5 text-sm text-gray-900 dark:text-white">
                        @if($openingBalance)
                            <a href="{{ route('admin.journals.show', $openingBalance['journal_id']) }}" class="erp-link">
                                {{ $openingBalance['journal_number'] }}
                            </a>
                        @else
                            —
                        @endif
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="border-b border-gray-100 bg-gray-50/80 text-left text-xs uppercase tracking-wide text-gray-500 dark:border-gray-800 dark:bg-gray-900/50 dark:text-gray-400">
                        <tr>
                            <th class="px-5 py-3 font-medium">Date</th>
                            <th class="px-5 py-3 font-medium">Voucher</th>
                            <th class="px-5 py-3 font-medium">Side</th>
                            <th class="px-5 py-3 font-medium text-right">Amount</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse(($openingHistory ?? collect()) as $row)
                            <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-900/40">
                                <td class="px-5 py-3 tabular-nums text-gray-600 dark:text-gray-400">{{ $row['date'] }}</td>
                                <td class="px-5 py-3">
                                    <a href="{{ route('admin.journals.show', $row['journal_id']) }}" class="erp-link font-medium">
                                        {{ $row['journal_number'] }}
                                    </a>
                                </td>
                                <td class="px-5 py-3 capitalize text-gray-600 dark:text-gray-400">{{ $row['side'] }}</td>
                                <td class="px-5 py-3 text-right tabular-nums text-gray-900 dark:text-white">
                                    {{ number_format((float) $row['amount'], 2) }} {{ $ccy }}
                                </td>
                                <td class="px-5 py-3">
                                    <span @class([
                                        'inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium capitalize',
                                        'bg-success-50 text-success-700 dark:bg-success-950/40 dark:text-success-300' => $row['status'] === 'posted',
                                        'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400' => $row['status'] !== 'posted',
                                    ])>
                                        {{ $row['status'] === 'posted' ? 'Current' : 'Cleared' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                                    No opening balance has been posted for this ledger yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="rounded-2xl border border-dashed border-gray-200 bg-gray-50/60 px-5 py-4 dark:border-gray-800 dark:bg-gray-900/30">
            <p class="text-sm font-medium text-gray-900 dark:text-white">No opening balance on this account</p>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                @if($account->is_group)
                    This is a <span class="font-medium">group</span> (folder in the chart). Only child <span class="font-medium">ledgers</span> can hold an opening balance.
                @elseif($account->type === 'expense')
                    <span class="font-medium">Expense</span> ledgers do not use opening balances — they start at zero each period.
                @else
                    Opening balance is only for active asset, liability, equity, and income ledgers.
                @endif
                <a href="{{ route('admin.accounts.opening-balances') }}" class="erp-link ml-1">Open the chart-wide sheet →</a>
            </p>
        </div>
    @endif

    @if($account->is_group && $account->children->isNotEmpty())
        <div class="erp-table-card">
            <div class="erp-table-card-header flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="erp-h3">Child accounts</h2>
                    <p class="erp-caption">{{ $account->children->count() }} accounts directly under this group.</p>
                </div>
                <a href="{{ route('admin.accounts.create', ['parent_id' => $account->id]) }}" class="erp-btn-secondary !px-3 !py-1.5 !text-sm">Add child</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="border-b border-gray-100 bg-gray-50/80 text-left text-xs uppercase tracking-wide text-gray-500 dark:border-gray-800 dark:bg-gray-900/50 dark:text-gray-400">
                        <tr>
                            <th class="px-5 py-3 font-medium">Code</th>
                            <th class="px-5 py-3 font-medium">Name</th>
                            <th class="px-5 py-3 font-medium">Kind</th>
                            <th class="px-5 py-3 font-medium">Type</th>
                            <th class="px-5 py-3 font-medium text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach($account->children as $child)
                            <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-900/40">
                                <td class="px-5 py-3 font-mono text-xs text-gray-600 dark:text-gray-400">{{ $child->code }}</td>
                                <td class="px-5 py-3 text-gray-900 dark:text-white">
                                    <a href="{{ route('admin.accounts.show', $child) }}" class="erp-link">{{ $child->name }}</a>
                                </td>
                                <td class="px-5 py-3 text-gray-600 dark:text-gray-400">{{ $child->is_group ? 'Group' : 'Ledger' }}</td>
                                <td class="px-5 py-3 capitalize text-gray-600 dark:text-gray-400">{{ $child->type }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('admin.accounts.show', $child) }}" class="erp-btn-secondary !px-2.5 !py-1 !text-xs">View</a>
                                        <a href="{{ route('admin.accounts.edit', $child) }}" class="erp-btn-secondary !px-2.5 !py-1 !text-xs">Edit</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="border-t border-gray-100 pt-4 dark:border-gray-800">
        <p class="text-xs text-gray-500 dark:text-gray-400">
            Created {{ $account->created_at?->diffForHumans() ?? '—' }}
            · Updated {{ $account->updated_at?->diffForHumans() ?? '—' }}
        </p>
    </div>

    {{-- LOCAL-PENDING-PUSH: type-to-confirm account delete on show — keep on next push. --}}
    <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900/40"
         x-data="{ confirmCode: '', required: @js($account->code) }">
        <div class="border-b border-gray-100 px-5 py-4 dark:border-gray-800">
            <p class="text-sm font-semibold text-gray-900 dark:text-white">Delete account</p>
            <p class="mt-1 text-xs leading-relaxed text-gray-500 dark:text-gray-400">
                Type the account code
                <span class="font-mono font-semibold text-gray-800 dark:text-gray-200">{{ $account->code }}</span>
                to enable permanent delete. Prefer Edit → Inactive if this account has history.
            </p>
        </div>
        <form action="{{ route('admin.accounts.destroy', $account) }}"
              method="POST"
              class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-end"
              @submit="if (confirmCode !== required) { $event.preventDefault() }">
            @csrf
            @method('DELETE')
            <div class="min-w-0 flex-1 space-y-1.5">
                <label for="show_delete_confirm_code" class="block text-xs font-medium text-gray-600 dark:text-gray-400">
                    Type <span class="font-mono">{{ $account->code }}</span> to confirm
                </label>
                <input id="show_delete_confirm_code"
                       type="text"
                       x-model="confirmCode"
                       autocomplete="off"
                       placeholder="{{ $account->code }}"
                       class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2.5 font-mono text-sm text-gray-900 placeholder-gray-400 focus:border-error-500 focus:ring-2 focus:ring-error-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
            </div>
            <button type="submit"
                    class="inline-flex items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold transition"
                    :disabled="confirmCode !== required"
                    :class="confirmCode === required
                        ? 'bg-error-600 text-white hover:bg-error-700'
                        : 'cursor-not-allowed bg-gray-100 text-gray-400 dark:bg-gray-800 dark:text-gray-500'">
                Delete permanently
            </button>
        </form>
    </div>
</div>
@endsection
