{{-- LOCAL-PENDING-PUSH: journal voucher show with clear PDF/print actions — keep on next push. --}}
@extends('layouts.app')

@section('content')
@php
    $ccy = config('app.currency', 'BDT');
    $pdfUrl = route('admin.journals.pdf', $journal);
@endphp

<div class="erp-page max-w-5xl">
    <x-admin.page-header
        :title="$journal->number"
        :subtitle="$journal->entry_date->format('d M Y').' · '.ucfirst(str_replace('_', ' ', $journal->journal_type)).' · '.ucfirst($journal->status)"
        eyebrow="Journal voucher"
    >
        <x-slot:actions>
            <a href="{{ route('admin.journals.index') }}" class="erp-btn-secondary">Back to list</a>
            {{-- LOCAL-PENDING-PUSH: styled PDF voucher button — keep on next push. --}}
            <x-admin.pdf-button :href="$pdfUrl" label="Download PDF" variant="button" />
            @if($journal->isEditable())
                <a href="{{ route('admin.journals.edit', $journal) }}" class="erp-btn-secondary">Edit</a>
                <form method="POST" action="{{ route('admin.journals.post', $journal) }}" class="inline">
                    @csrf
                    <button type="submit" class="erp-btn-primary">Post</button>
                </form>
            @elseif($journal->status === 'posted')
                <form method="POST" action="{{ route('admin.journals.reverse', $journal) }}" class="inline"
                      onsubmit="return confirm('Reverse {{ $journal->number }}? A reversing voucher will be created.');">
                    @csrf
                    <button type="submit" class="erp-btn-secondary">Reverse</button>
                </form>
            @endif
        </x-slot:actions>
    </x-admin.page-header>

    @if(session('status'))
        <div class="rounded-xl border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-800 dark:border-success-900/40 dark:bg-success-950/30 dark:text-success-300">
            {{ session('status') }}
        </div>
    @endif

    @error('journal')
        <div class="rounded-xl border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700 dark:border-error-900/40 dark:bg-error-950/30 dark:text-error-300">
            {{ $message }}
        </div>
    @enderror

    {{-- LOCAL-PENDING-PUSH: prompt to print voucher immediately after post — keep on next push. --}}
    @if(session('offer_journal_pdf'))
        <div class="flex flex-col gap-3 rounded-2xl border border-brand-200 bg-brand-50/70 px-5 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-brand-900/40 dark:bg-brand-950/30">
            <div>
                <p class="text-sm font-semibold text-brand-900 dark:text-brand-200">Print this voucher</p>
                <p class="mt-0.5 text-xs text-brand-800/80 dark:text-brand-300/80">
                    Download the PDF now for your hard-copy file.
                </p>
            </div>
            <x-admin.pdf-button :href="$pdfUrl" label="Download PDF voucher" variant="primary" class="shrink-0" />
        </div>
    @endif

    @if($journal->description)
        <p class="text-sm text-gray-700 dark:text-gray-300">{{ $journal->description }}</p>
    @endif

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-admin.stat-card label="Total debit" :value="number_format($journal->totalDebit(), 2).' '.$ccy" />
        <x-admin.stat-card label="Total credit" :value="number_format($journal->totalCredit(), 2).' '.$ccy" />
        <x-admin.stat-card
            label="Status"
            :value="ucfirst($journal->status)"
            :tone="$journal->status === 'posted' ? 'success' : 'default'"
        />
    </div>

    <div class="erp-table-card">
        <div class="erp-table-card-header flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="erp-h3">Voucher lines</h2>
                <p class="erp-caption">{{ $journal->lines->count() }} lines</p>
            </div>
            <x-admin.pdf-button :href="$pdfUrl" label="PDF voucher" />
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="border-b border-gray-100 bg-gray-50/80 text-left text-xs uppercase tracking-wide text-gray-500 dark:border-gray-800 dark:bg-gray-900/50 dark:text-gray-400">
                    <tr>
                        <th class="px-5 py-3 font-medium">Account</th>
                        <th class="px-5 py-3 font-medium">Description</th>
                        <th class="px-5 py-3 font-medium text-right">Debit</th>
                        <th class="px-5 py-3 font-medium text-right">Credit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach($journal->lines as $line)
                        <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-900/40">
                            <td class="px-5 py-3 text-gray-900 dark:text-white">
                                {{ $line->account?->code }} — {{ $line->account?->name }}
                            </td>
                            <td class="px-5 py-3 text-gray-600 dark:text-gray-400">{{ $line->description ?: '—' }}</td>
                            <td class="px-5 py-3 text-right tabular-nums text-gray-900 dark:text-white">
                                {{ number_format((float) $line->debit, 2) }}
                            </td>
                            <td class="px-5 py-3 text-right tabular-nums text-gray-900 dark:text-white">
                                {{ number_format((float) $line->credit, 2) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t border-gray-200 bg-gray-50/80 dark:border-gray-700 dark:bg-gray-900/50">
                    <tr>
                        <td colspan="2" class="px-5 py-3 text-sm font-semibold text-gray-900 dark:text-white">Totals</td>
                        <td class="px-5 py-3 text-right text-sm font-semibold tabular-nums text-gray-900 dark:text-white">
                            {{ number_format($journal->totalDebit(), 2) }}
                        </td>
                        <td class="px-5 py-3 text-right text-sm font-semibold tabular-nums text-gray-900 dark:text-white">
                            {{ number_format($journal->totalCredit(), 2) }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-gray-500 dark:text-gray-400">
        <p>
            @if($journal->postedByUser)
                Posted by {{ $journal->postedByUser->name }}
                @if($journal->posted_at)
                    · {{ $journal->posted_at->format('d M Y H:i') }}
                @endif
            @else
                Not posted yet
            @endif
        </p>
        <x-admin.pdf-button :href="$pdfUrl" label="Download PDF voucher" variant="button" />
    </div>
</div>
@endsection
