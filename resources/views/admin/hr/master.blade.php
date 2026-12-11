@extends('layouts.app')

@section('content')
@php
    $lists = [
        ['kind' => 'department', 'title' => 'Departments', 'singular' => 'department', 'rows' => $departments, 'countKey' => 'department'],
        ['kind' => 'position', 'title' => 'Positions', 'singular' => 'position', 'rows' => $positions, 'countKey' => 'position'],
        ['kind' => 'work_zone', 'title' => 'Work zones', 'singular' => 'work zone', 'rows' => $workZones, 'countKey' => 'work_zone'],
    ];
    $modalState = [
        'open' => session()->has('hr_modal'),
        'mode' => session('hr_modal', ''),
        'action' => session('hr_action', ''),
        'heading' => session('hr_heading', ''),
        'name' => old('name', ''),
        'kind' => old('kind', 'department'),
        'percent' => old('percent', ''),
        'times' => old('times_per_year', '1'),
    ];
@endphp

<div class="space-y-6" x-data="hrMaster(@js($modalState))" @keydown.escape.window="close()">
    <x-admin.page-header
        title="HR master"
        subtitle="Departments, positions, work zones, working schedules, leave types, and the salary rules used on contracts and payroll."
        eyebrow="HR & employees"
        icon="default"
    />

    @if(session('status'))
        <div class="rounded-xl border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-300">{{ session('status') }}</div>
    @endif
    @if($errors->any() && ! session('hr_modal'))
        <div class="rounded-xl border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    <div class="grid gap-6 xl:grid-cols-3">
        @foreach($lists as $list)
            <section class="erp-table-card">
                <div class="erp-table-card-header flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <h2 class="erp-h3">{{ $list['title'] }}</h2>
                        <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-400">{{ number_format((int) $headcounts[$list['countKey']]->sum()) }} people</span>
                    </div>
                    <button type="button"
                            class="erp-btn-primary erp-btn--sm"
                            @click="openAddOption(@js($list['kind']), @js('Add '.$list['singular']))">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        Add
                    </button>
                </div>
                <div class="erp-table-wrap">
                    <table class="erp-table w-full">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th class="is-right">People</th>
                                <th class="is-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($list['rows'] as $row)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                    <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-white">
                                        @if($list['kind'] === 'department')
                                            <span class="mr-2 font-mono text-xs text-gray-500">{{ str_pad((string) max(1, (int) floor($row->sort_order / 10)), 2, '0', STR_PAD_LEFT) }}</span>
                                        @endif
                                        {{ $row->name }}
                                    </td>
                                    <td class="is-right px-4 py-3 text-sm font-semibold tabular-nums text-gray-900 dark:text-white">{{ number_format((int) ($headcounts[$list['countKey']][$row->name] ?? 0)) }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <x-admin.action-group class="justify-end">
                                            <button type="button"
                                                    class="erp-btn-action"
                                                    @click="openEditOption(@js(route('admin.hr-master.options.update', $row)), @js($row->name), @js('Edit '.$list['singular']))">
                                                <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                                Edit
                                            </button>
                                            <button type="button"
                                                    class="erp-btn-action-danger"
                                                    @click="openDelete(@js(route('admin.hr-master.options.destroy', $row)), @js($row->name), @js('Remove '.$row->name.'? Employees who already use it keep that value until you change them.'))">
                                                <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                                Delete
                                            </button>
                                        </x-admin.action-group>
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
        @endforeach
    </div>

    <section class="erp-table-card">
        <div class="erp-table-card-header flex items-center justify-between gap-3">
            <div>
                <h2 class="erp-h3">Working schedules</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Standard hours used when a contract is added. Add or remove the ones this company uses.</p>
            </div>
            <button type="button" class="erp-btn-primary erp-btn--sm" @click="openAddOption('working_schedule', 'Add working schedule')">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Add
            </button>
        </div>
        <div class="erp-table-wrap">
            <table class="erp-table w-full">
                <thead>
                    <tr>
                        <th>Schedule</th>
                        <th class="is-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($schedules as $schedule)
                        <tr>
                            <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-white">{{ $schedule->name }}</td>
                            <td class="px-4 py-3 text-right">
                                <x-admin.action-group class="justify-end">
                                    <button type="button" class="erp-btn-action" @click="openEditOption(@js(route('admin.hr-master.options.update', $schedule)), @js($schedule->name), 'Edit working schedule')">Edit</button>
                                    <button type="button" class="erp-btn-action-danger" @click="openDelete(@js(route('admin.hr-master.options.destroy', $schedule)), @js($schedule->name), @js('Remove '.$schedule->name.'? Contracts that already use it keep that text until you change them.'))">Delete</button>
                                </x-admin.action-group>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="px-4 py-8 text-center text-sm text-gray-500">No schedules yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="erp-table-card">
        <div class="erp-table-card-header flex items-center justify-between gap-3">
            <div>
                <h2 class="erp-h3">Leave types</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">These are the choices on a leave request. Add or remove the types this company uses.</p>
            </div>
            <button type="button" class="erp-btn-primary erp-btn--sm" @click="openAddOption('leave_type', 'Add leave type')">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Add
            </button>
        </div>
        <div class="erp-table-wrap">
            <table class="erp-table w-full">
                <thead>
                    <tr>
                        <th>Type</th>
                        <th class="is-right">Requests</th>
                        <th class="is-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($leaveTypes as $leaveType)
                        <tr>
                            <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-white">{{ $leaveType->name }}</td>
                            <td class="is-right px-4 py-3 text-sm font-semibold tabular-nums text-gray-900 dark:text-white">{{ number_format((int) ($leaveCounts[$leaveType->name] ?? 0)) }}</td>
                            <td class="px-4 py-3 text-right">
                                <x-admin.action-group class="justify-end">
                                    <button type="button" class="erp-btn-action" @click="openEditOption(@js(route('admin.hr-master.options.update', $leaveType)), @js($leaveType->name), 'Edit leave type')">Edit</button>
                                    <button type="button" class="erp-btn-action-danger" @click="openDelete(@js(route('admin.hr-master.options.destroy', $leaveType)), @js($leaveType->name), @js('Remove '.$leaveType->name.'? Leave requests that already use it keep that type.'))">Delete</button>
                                </x-admin.action-group>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-4 py-8 text-center text-sm text-gray-500">No leave types yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="erp-table-card">
        <div class="erp-table-card-header flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="erp-h3">Monthly salary split</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Percents of gross monthly pay. They should add up to 100%.</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ abs($splitTotal - 100) < 0.01 ? 'bg-success-50 text-success-700 dark:bg-success-500/10 dark:text-success-300' : 'bg-error-50 text-error-700 dark:bg-error-500/10 dark:text-error-300' }}">
                    Total {{ number_format($splitTotal, 2) }}%
                </span>
                <button type="button" class="erp-btn-primary erp-btn--sm" @click="openAddSplit()">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Add
                </button>
            </div>
        </div>
        <div class="erp-table-wrap">
            <table class="erp-table w-full">
                <thead>
                    <tr>
                        <th>Line</th>
                        <th>% of gross</th>
                        <th class="is-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($splits as $line)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-white">{{ $line->name }}</td>
                            <td class="px-4 py-3 text-sm tabular-nums text-gray-700 dark:text-gray-300">{{ number_format((float) $line->percent, 2) }}%</td>
                            <td class="px-4 py-3 text-right">
                                <x-admin.action-group class="justify-end">
                                    <button type="button"
                                            class="erp-btn-action"
                                            @click="openEditSplit(@js(route('admin.hr-master.components.update', $line)), @js($line->name), @js((string) $line->percent))">
                                        <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                        Edit
                                    </button>
                                    <button type="button"
                                            class="erp-btn-action-danger"
                                            @click="openDelete(@js(route('admin.hr-master.components.destroy', $line)), @js($line->name), @js('Remove '.$line->name.' from the monthly split? New contracts will use the lines that remain.'))">
                                        <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                        Delete
                                    </button>
                                </x-admin.action-group>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="erp-table-card">
        <div class="erp-table-card-header flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="erp-h3">Bonus categories</h2>
                <p class="mt-1 max-w-2xl text-sm text-gray-500 dark:text-gray-400">Name each bonus yourself. The amount is a percent of basic salary, paid the number of times you set each year. Daily allowance stays on the contract and is not part of this list.</p>
            </div>
            <button type="button" class="erp-btn-primary shrink-0" @click="openAddBonus()">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Add bonus
            </button>
        </div>
        <div class="erp-table-wrap">
            <table class="erp-table w-full min-w-[640px]">
                <thead>
                    <tr>
                        <th>Bonus name</th>
                        <th>% of basic</th>
                        <th>Times / year</th>
                        <th>Yearly</th>
                        <th class="is-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bonuses as $bonus)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-medium text-gray-900 dark:text-white">{{ $bonus->name }}</span>
                                    @if($bonus->is_locked)
                                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-400">Standard</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 text-sm tabular-nums text-gray-700 dark:text-gray-300">{{ number_format((float) $bonus->percent, 2) }}%</td>
                            <td class="px-4 py-3 text-sm tabular-nums text-gray-700 dark:text-gray-300">{{ (int) ($bonus->times_per_year ?? 1) }}</td>
                            <td class="px-4 py-3 text-sm tabular-nums text-gray-700 dark:text-gray-300">{{ number_format((float) $bonus->percent * (int) ($bonus->times_per_year ?? 1), 2) }}% of basic</td>
                            <td class="px-4 py-3 text-right">
                                <x-admin.action-group class="justify-end">
                                    <button type="button"
                                            class="erp-btn-action"
                                            @click="openEditBonus(@js(route('admin.hr-master.components.update', $bonus)), @js($bonus->name), @js((string) $bonus->percent), @js((string) ($bonus->times_per_year ?? 1)))">
                                        <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                        Edit
                                    </button>
                                    @unless($bonus->is_locked)
                                        <button type="button"
                                                class="erp-btn-action-danger"
                                                @click="openDelete(@js(route('admin.hr-master.components.destroy', $bonus)), @js($bonus->name), @js('Remove '.$bonus->name.'? New contracts will no longer include this bonus.'))">
                                            <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                            Delete
                                        </button>
                                    @endunless
                                </x-admin.action-group>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-sm text-gray-500">No bonus categories yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div x-show="open"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 p-4 backdrop-blur-sm dark:bg-gray-900/80"
         @click.self="close()">
        <div class="relative max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-700 dark:bg-gray-900"
             @click.stop
             role="dialog"
             aria-modal="true">
            <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                <div>
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white" x-text="heading"></h3>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400" x-show="isBonus" x-cloak>Use any name you want. It is what shows on the contract.</p>
                </div>
                <button type="button"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100 hover:text-gray-500 dark:hover:bg-gray-800 dark:hover:text-gray-300"
                        @click="close()"
                        aria-label="Close">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <form method="POST" :action="action" class="px-6 py-5">
                @csrf
                <template x-if="httpMethod !== 'POST'">
                    <input type="hidden" name="_method" :value="httpMethod">
                </template>
                <input type="hidden" name="kind" :value="kind" x-show="mode === 'add-option'">

                <p class="text-sm text-gray-600 dark:text-gray-300" x-show="mode === 'delete'" x-cloak x-text="confirmText"></p>
                <div class="space-y-4" x-show="mode !== 'delete'">
                    <div>
                        <label class="erp-label" for="hr-master-name">Name <span class="text-error-500">*</span></label>
                        <input id="hr-master-name" type="text" name="name" x-model="name" :required="mode !== 'delete'" class="erp-input" :placeholder="isBonus ? 'e.g. Performance bonus, Eid bonus' : 'Name'">
                        @error('name')
                            <p class="mt-1 text-sm text-error-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div x-show="showsPercent" x-cloak>
                        <label class="erp-label" for="hr-master-percent" x-text="isBonus ? '% of basic' : '% of gross'"></label>
                        <input id="hr-master-percent" type="number" name="percent" x-model="percent" step="0.01" min="0" class="erp-input" :required="showsPercent">
                        @error('percent')
                            <p class="mt-1 text-sm text-error-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div x-show="isBonus" x-cloak>
                        <label class="erp-label" for="hr-master-times">Times per year</label>
                        <input id="hr-master-times" type="number" name="times_per_year" x-model="times" min="1" max="12" class="erp-input" :required="isBonus">
                        @error('times_per_year')
                            <p class="mt-1 text-sm text-error-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-3 border-t border-gray-100 pt-4 dark:border-gray-800">
                    <button type="button" class="erp-btn-secondary" @click="close()">Cancel</button>
                    <button type="submit" :class="mode === 'delete' ? 'erp-btn-danger' : 'erp-btn-primary'" x-text="mode === 'delete' ? 'Delete' : submitLabel"></button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function hrMaster(initial) {
        return {
            open: !!initial.open,
            mode: initial.mode || '',
            action: initial.action || '',
            heading: initial.heading || '',
            name: initial.name || '',
            kind: initial.kind || 'department',
            percent: initial.percent || '',
            times: initial.times || '1',
            confirmText: '',
            get httpMethod() {
                if (this.mode === 'delete') return 'DELETE';
                if (this.mode.startsWith('edit-')) return 'PATCH';
                return 'POST';
            },
            get isBonus() {
                return this.mode === 'add-bonus' || this.mode === 'edit-bonus';
            },
            get showsPercent() {
                return this.isBonus || this.mode === 'edit-split' || this.mode === 'add-split';
            },
            get submitLabel() {
                if (this.mode === 'add-option' || this.mode === 'add-bonus' || this.mode === 'add-split') return 'Save';
                return 'Save changes';
            },
            close() {
                this.open = false;
            },
            openAddOption(kind, heading) {
                this.mode = 'add-option';
                this.action = @js(route('admin.hr-master.options.store'));
                this.heading = heading;
                this.kind = kind;
                this.name = '';
                this.confirmText = '';
                this.open = true;
            },
            openEditOption(action, name, heading) {
                this.mode = 'edit-option';
                this.action = action;
                this.heading = heading;
                this.name = name;
                this.confirmText = '';
                this.open = true;
            },
            openAddSplit() {
                this.mode = 'add-split';
                this.action = @js(route('admin.hr-master.splits.store'));
                this.heading = 'Add salary line';
                this.name = '';
                this.percent = '';
                this.confirmText = '';
                this.open = true;
            },
            openEditSplit(action, name, percent) {
                this.mode = 'edit-split';
                this.action = action;
                this.heading = 'Edit salary line';
                this.name = name;
                this.percent = percent;
                this.confirmText = '';
                this.open = true;
            },
            openAddBonus() {
                this.mode = 'add-bonus';
                this.action = @js(route('admin.hr-master.bonuses.store'));
                this.heading = 'Add bonus';
                this.name = '';
                this.percent = '100';
                this.times = '1';
                this.confirmText = '';
                this.open = true;
            },
            openEditBonus(action, name, percent, times) {
                this.mode = 'edit-bonus';
                this.action = action;
                this.heading = 'Edit bonus';
                this.name = name;
                this.percent = percent;
                this.times = times;
                this.confirmText = '';
                this.open = true;
            },
            openDelete(action, name, confirmText) {
                this.mode = 'delete';
                this.action = action;
                this.heading = 'Delete ' + name;
                this.name = name;
                this.confirmText = confirmText;
                this.open = true;
            },
        };
    }
</script>
@endpush
