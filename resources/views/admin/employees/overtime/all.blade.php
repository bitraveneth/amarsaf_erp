@extends('layouts.app')

@section('content')
@php
    $statusStyles = [
        'pending' => 'bg-warning-50 text-warning-700 dark:bg-warning-500/10 dark:text-warning-300',
        'approved' => 'bg-success-50 text-success-700 dark:bg-success-500/10 dark:text-success-300',
        'rejected' => 'bg-error-50 text-error-700 dark:bg-error-500/10 dark:text-error-300',
        'paid' => 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300',
    ];
@endphp
<div class="space-y-8">
    <div class="flex flex-col gap-6 lg:flex-row lg:items-start lg:justify-between">
        <div class="flex items-start gap-4">
            <div class="relative">
                <div class="absolute -inset-1 rounded-full bg-gradient-to-r from-brand-500 to-brand-600 opacity-20 blur"></div>
                <div class="relative flex h-16 w-16 items-center justify-center rounded-full bg-gradient-to-br from-brand-500 to-brand-600 text-white shadow-xl">
                    <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="bg-gradient-to-r from-gray-900 to-gray-700 bg-clip-text text-3xl font-bold text-transparent dark:from-white dark:to-gray-300">Overtime</h1>
                    <span class="inline-flex items-center rounded-full bg-brand-50 px-3 py-1 text-xs font-medium text-brand-700 dark:bg-brand-500/20 dark:text-brand-400">Hours</span>
                </div>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">All overtime requests across employees</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.employees.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 shadow-xs hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800">Employees</a>
            <a href="{{ route('admin.overtime.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-brand-500 to-brand-600 px-5 py-2.5 text-sm font-semibold text-white shadow-md hover:from-brand-600 hover:to-brand-700">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                New overtime
            </a>
        </div>
    </div>

    @if(session('status'))
        <div class="rounded-xl border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-800 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-300">{{ session('status') }}</div>
    @endif

    <div class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-4">
        <div class="relative overflow-hidden rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <span class="text-sm font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Requests</span>
            <p class="mt-3 text-3xl font-bold text-gray-900 dark:text-white">{{ number_format($summary['count']) }}</p>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">All overtime records</p>
        </div>
        <div class="relative overflow-hidden rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <span class="text-sm font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Hours</span>
            <p class="mt-3 text-3xl font-bold text-gray-900 dark:text-white">{{ number_format($summary['hours'], 1) }}</p>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Total hours logged</p>
        </div>
        <div class="relative overflow-hidden rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <span class="text-sm font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Amount</span>
            <p class="mt-3 text-3xl font-bold text-gray-900 dark:text-white">{{ number_format($summary['amount'], 0) }}</p>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">BDT across all requests</p>
        </div>
        <div class="relative overflow-hidden rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <span class="text-sm font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Pending</span>
            <p class="mt-3 text-3xl font-bold text-warning-600 dark:text-warning-400">{{ number_format($summary['pending']) }}</p>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Waiting for a decision</p>
        </div>
    </div>

    <form method="GET" class="flex flex-wrap items-end gap-3 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900">
        <div>
            <label class="mb-1 block text-xs font-medium uppercase tracking-wider text-gray-500" for="status">Status</label>
            <select id="status" name="status" class="rounded-xl border border-gray-200 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                <option value="">All</option>
                @foreach(\App\Models\EmployeeOvertime::statuses() as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="erp-btn-secondary">Filter</button>
    </form>

    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 dark:bg-gray-800/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Employee</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Hours</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Rate</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Amount</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Status</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-400">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($records as $record)
                        <tr class="hover:bg-gray-50/80 dark:hover:bg-gray-800/40">
                            <td class="px-6 py-4 text-sm font-medium text-gray-900 dark:text-white">{{ $record->work_date->format('d M Y') }}</td>
                            <td class="px-6 py-4 text-sm text-gray-700 dark:text-gray-200">{{ $record->employee->name }}</td>
                            <td class="px-6 py-4 text-right text-sm tabular-nums text-gray-900 dark:text-white">{{ number_format($record->hours, 2) }}</td>
                            <td class="px-6 py-4 text-right text-sm tabular-nums text-gray-700 dark:text-gray-200">{{ number_format($record->rate_multiplier, 2) }}×</td>
                            <td class="px-6 py-4 text-right text-sm font-medium tabular-nums text-gray-900 dark:text-white">BDT {{ number_format($record->amount, 2) }}</td>
                            <td class="px-6 py-4">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold capitalize {{ $statusStyles[$record->status] ?? $statusStyles['pending'] }}">{{ $record->status }}</span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('admin.employees.overtime.edit', [$record->employee, $record]) }}" class="erp-btn-action">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-16 text-center">
                                <p class="text-base font-medium text-gray-900 dark:text-white">No overtime yet</p>
                                <p class="mt-1 text-sm text-gray-500">New requests will show up here with hours, rate, and status.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($records->hasPages())
            <div class="border-t border-gray-100 px-6 py-4 dark:border-gray-800">{{ $records->links() }}</div>
        @endif
    </div>
</div>
@endsection
