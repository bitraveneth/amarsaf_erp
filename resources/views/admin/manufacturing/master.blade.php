@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-admin.page-header
        title="Manufacturing master"
        subtitle="Production lines and shifts used when a run is recorded. A line can carry a daily capacity so today's output can be compared with what the line can make."
        eyebrow="Manufacturing"
        icon="manufacturing"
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
            <h2 class="erp-h3">Batch code</h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">New lots use this pattern. You do not type the code. Tokens: {SKU}, {YYYY}, {YY}, {MM}, {DD}, {YYYYMMDD}, {LINE}, {SEQ:3}.</p>
        </div>
        <form method="POST" action="{{ route('admin.manufacturing-master.batch-code') }}" class="grid gap-3 px-4 py-4 sm:grid-cols-[1fr_auto] sm:items-end">
            @csrf
            @method('PATCH')
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-500" for="batch_pattern">Pattern</label>
                <input id="batch_pattern" name="pattern" required value="{{ old('pattern', $batchPattern) }}" class="erp-input w-full font-mono" placeholder="{SKU}-{YYYYMMDD}-{SEQ:3}">
                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Next code looks like <span class="font-mono text-gray-800 dark:text-gray-200">{{ $batchExample }}</span></p>
            </div>
            <button type="submit" class="erp-btn-primary">Save pattern</button>
        </form>
    </section>

    <section class="erp-table-card">
        <div class="erp-table-card-header">
            <h2 class="erp-h3">Production lines</h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">These names appear on the production order. Capacity is units per shift. A line already used on a run cannot be deleted. Renaming it updates those runs.</p>
        </div>
        <form method="POST" action="{{ route('admin.manufacturing-master.store') }}" class="grid gap-3 border-b border-gray-100 px-4 py-4 dark:border-gray-800 sm:grid-cols-[1fr_10rem_auto] sm:items-end">
            @csrf
            <input type="hidden" name="kind" value="line">
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-500" for="line_name">Line name</label>
                <input id="line_name" name="name" required class="erp-input w-full" placeholder="e.g. Line 3">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-500" for="line_capacity">Capacity</label>
                <input id="line_capacity" name="capacity" type="number" min="0" class="erp-input w-full" placeholder="Optional">
            </div>
            <button type="submit" class="erp-btn-primary">Add</button>
        </form>
        <div class="divide-y divide-gray-100 dark:divide-gray-800">
            @forelse($lines as $row)
                @php $used = $row->usageCount(); @endphp
                <article class="grid gap-4 px-4 py-4 lg:grid-cols-[1fr_10rem_auto] lg:items-center" x-data="{ editing: false }">
                    <form id="line-{{ $row->id }}" method="POST" action="{{ route('admin.manufacturing-master.update', $row) }}" class="hidden">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="kind" value="line">
                    </form>
                    <div>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white" x-show="!editing">{{ $row->name }}</p>
                        <input form="line-{{ $row->id }}" x-show="editing" x-cloak name="name" value="{{ $row->name }}" required class="erp-input w-full">
                    </div>
                    <div>
                        <p class="text-sm tabular-nums text-gray-600 dark:text-gray-300" x-show="!editing">{{ $row->capacity !== null ? number_format($row->capacity) : 'No capacity' }}</p>
                        <input form="line-{{ $row->id }}" x-show="editing" x-cloak name="capacity" type="number" min="0" value="{{ $row->capacity }}" class="erp-input w-full" placeholder="Optional">
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-3 lg:justify-end">
                        <p class="text-sm tabular-nums text-gray-500">{{ number_format($used) }} {{ $used === 1 ? 'run' : 'runs' }}</p>
                        <div class="flex gap-2">
                            <button type="button" class="erp-btn-action" x-show="!editing" @click="editing = true">Edit</button>
                            <button type="submit" form="line-{{ $row->id }}" class="erp-btn-action" x-show="editing" x-cloak>Save</button>
                            <button type="button" class="erp-btn-action" x-show="editing" x-cloak @click="editing = false; document.getElementById('line-{{ $row->id }}').reset()">Cancel</button>
                            <button type="submit" form="line-delete-{{ $row->id }}" class="erp-btn-action-danger" @disabled($used > 0)>Delete</button>
                        </div>
                    </div>
                    <form id="line-delete-{{ $row->id }}" method="POST" action="{{ route('admin.manufacturing-master.destroy', $row) }}" class="hidden" onsubmit="return confirm('Delete this production line?');">
                        @csrf
                        @method('DELETE')
                    </form>
                </article>
            @empty
                <p class="px-4 py-8 text-center text-sm text-gray-500">No production lines yet.</p>
            @endforelse
        </div>
    </section>

    <section class="erp-table-card">
        <div class="erp-table-card-header">
            <h2 class="erp-h3">Shifts</h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Morning, evening, night, or any shift this plant actually runs. A shift already used on a run cannot be deleted.</p>
        </div>
        <form method="POST" action="{{ route('admin.manufacturing-master.store') }}" class="flex gap-2 border-b border-gray-100 px-4 py-4 dark:border-gray-800">
            @csrf
            <input type="hidden" name="kind" value="shift">
            <input name="name" required class="erp-input w-full" placeholder="e.g. Night">
            <button type="submit" class="erp-btn-primary erp-btn--sm shrink-0">Add</button>
        </form>
        <div class="divide-y divide-gray-100 dark:divide-gray-800">
            @forelse($shifts as $row)
                @php $used = $row->usageCount(); @endphp
                <article class="grid gap-4 px-4 py-4 lg:grid-cols-[1fr_auto] lg:items-center" x-data="{ editing: false }">
                    <form id="shift-{{ $row->id }}" method="POST" action="{{ route('admin.manufacturing-master.update', $row) }}" class="hidden">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="kind" value="shift">
                    </form>
                    <div>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white" x-show="!editing">{{ $row->name }}</p>
                        <input form="shift-{{ $row->id }}" x-show="editing" x-cloak name="name" value="{{ $row->name }}" required class="erp-input w-full">
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-3 lg:justify-end">
                        <p class="text-sm tabular-nums text-gray-500">{{ number_format($used) }} {{ $used === 1 ? 'run' : 'runs' }}</p>
                        <div class="flex gap-2">
                            <button type="button" class="erp-btn-action" x-show="!editing" @click="editing = true">Edit</button>
                            <button type="submit" form="shift-{{ $row->id }}" class="erp-btn-action" x-show="editing" x-cloak>Save</button>
                            <button type="button" class="erp-btn-action" x-show="editing" x-cloak @click="editing = false; document.getElementById('shift-{{ $row->id }}').reset()">Cancel</button>
                            <button type="submit" form="shift-delete-{{ $row->id }}" class="erp-btn-action-danger" @disabled($used > 0)>Delete</button>
                        </div>
                    </div>
                    <form id="shift-delete-{{ $row->id }}" method="POST" action="{{ route('admin.manufacturing-master.destroy', $row) }}" class="hidden" onsubmit="return confirm('Delete this shift?');">
                        @csrf
                        @method('DELETE')
                    </form>
                </article>
            @empty
                <p class="px-4 py-8 text-center text-sm text-gray-500">No shifts yet.</p>
            @endforelse
        </div>
    </section>

    <section class="erp-table-card">
        <div class="erp-table-card-header">
            <h2 class="erp-h3">QC decisions</h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">These choices appear when a run is checked. The result decides whether the lot can go to stock. Keep at least one decision for approve all, partial, and reject all.</p>
        </div>
        <form method="POST" action="{{ route('admin.manufacturing-master.store') }}" class="grid gap-3 border-b border-gray-100 px-4 py-4 dark:border-gray-800 sm:grid-cols-[1fr_12rem_auto] sm:items-end">
            @csrf
            <input type="hidden" name="kind" value="qc_decision">
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-500" for="qc_name">Decision</label>
                <input id="qc_name" name="name" required class="erp-input w-full" placeholder="e.g. Approve with remarks">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-500" for="qc_code">Result</label>
                <select id="qc_code" name="code" class="erp-input w-full">
                    @foreach($qcResults as $code => $label)
                        <option value="{{ $code }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="erp-btn-primary">Add</button>
        </form>
        <div class="divide-y divide-gray-100 dark:divide-gray-800">
            @forelse($qcDecisions as $row)
                @php $locked = $row->isLastQcResult(); @endphp
                <article class="grid gap-4 px-4 py-4 lg:grid-cols-[1fr_10rem_auto] lg:items-center" x-data="{ editing: false }">
                    <form id="qc-{{ $row->id }}" method="POST" action="{{ route('admin.manufacturing-master.update', $row) }}" class="hidden">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="kind" value="qc_decision">
                    </form>
                    <div>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white" x-show="!editing">{{ $row->name }}</p>
                        <input form="qc-{{ $row->id }}" x-show="editing" x-cloak name="name" value="{{ $row->name }}" required class="erp-input w-full">
                    </div>
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-300" x-show="!editing">{{ $qcResults[$row->code] ?? $row->code }}</p>
                        <select form="qc-{{ $row->id }}" x-show="editing" x-cloak name="code" class="erp-input w-full">
                            @foreach($qcResults as $code => $label)
                                <option value="{{ $code }}" @selected($row->code === $code)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" class="erp-btn-action" x-show="!editing" @click="editing = true">Edit</button>
                        <button type="submit" form="qc-{{ $row->id }}" class="erp-btn-action" x-show="editing" x-cloak>Save</button>
                        <button type="button" class="erp-btn-action" x-show="editing" x-cloak @click="editing = false; document.getElementById('qc-{{ $row->id }}').reset()">Cancel</button>
                        <button type="submit" form="qc-delete-{{ $row->id }}" class="erp-btn-action-danger" @disabled($locked)>Delete</button>
                    </div>
                    <form id="qc-delete-{{ $row->id }}" method="POST" action="{{ route('admin.manufacturing-master.destroy', $row) }}" class="hidden" onsubmit="return confirm('Delete this QC decision?');">
                        @csrf
                        @method('DELETE')
                    </form>
                </article>
            @empty
                <p class="px-4 py-8 text-center text-sm text-gray-500">No QC decisions yet.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
