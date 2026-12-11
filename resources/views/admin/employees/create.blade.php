@extends('layouts.app')

@section('content')
@php
    $hireStep = session('hire_step', 'person');
    $includeContract = old('include_contract', '1') !== '0';
    $includeAllowance = old('include_allowance') === '1';
    if ($hireStep === 'pay' && ! $includeContract) {
        $hireStep = 'contract';
    }
    $startDefault = old('start_date', now()->format('Y-m-d'));
    $payrollRulesJson = $salaryRules->map(fn ($row) => [
        'code' => $row->code,
        'name' => $row->name,
        'group' => $row->group,
        'percent' => (float) $row->percent,
        'times_per_year' => $row->times_per_year,
    ])->values();
    $wizardState = [
        'step' => $hireStep,
        'includeContract' => $includeContract,
        'includeAllowance' => $includeAllowance,
        'codeMap' => $codePreview,
        'employeeCode' => $codePreview[old('department', '')] ?? ($codePreview[''] ?? ''),
    ];
@endphp

<div class="mx-auto max-w-5xl space-y-6"
     x-data="hireWizard(@js($wizardState))"
     @keydown.escape.window="clientError = ''">
    <x-admin.page-header
        title="Add employee"
        subtitle="One page for the person, job, contract, and pay. The employee ID and contract reference are assigned when you save."
        eyebrow="HR & employees"
        icon="default"
    >
        <x-slot:actions>
            <a href="{{ route('admin.employees.index') }}" class="erp-btn-secondary">All employees</a>
        </x-slot:actions>
    </x-admin.page-header>

    @if($errors->any())
        <div class="rounded-xl border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    <form action="{{ route('admin.employees.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6" novalidate @submit="onSubmit($event)">
        @csrf
        <input type="hidden" name="include_contract" :value="includeContract ? '1' : '0'">
        <input type="hidden" name="include_allowance" :value="includeAllowance ? '1' : '0'">

        <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="flex items-start gap-3 border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-sm font-bold text-white">01</span>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Person</h2>
                    <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">Name, blood group, and how to reach them at work.</p>
                </div>
            </div>
            <div class="space-y-5 p-6">
                <div class="flex flex-col gap-3 rounded-2xl border border-brand-100 bg-gradient-to-r from-brand-50 to-white px-5 py-4 dark:border-brand-500/20 dark:from-brand-500/10 dark:to-gray-900 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-brand-700 dark:text-brand-300">Employee ID</p>
                        <p class="mt-1 font-mono text-2xl font-bold tracking-wide text-gray-900 dark:text-white" x-text="employeeCode"></p>
                    </div>
                    <p class="max-w-xs text-xs text-gray-500 dark:text-gray-400">SAF, year, month, department order, then the next person in that department. Assigned when you save.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="erp-label" for="name">Full name <span class="text-error-500">*</span></label>
                        <input id="name" name="name" type="text" required value="{{ old('name') }}" class="erp-input" placeholder="e.g. Karim Ahmed">
                        @error('name')<p class="mt-1 text-sm text-error-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="erp-label" for="work_email">Work email</label>
                        <input id="work_email" name="work_email" type="email" value="{{ old('work_email') }}" class="erp-input" placeholder="name@company.com">
                        @error('work_email')<p class="mt-1 text-sm text-error-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="erp-label" for="work_phone">Work phone</label>
                        <input id="work_phone" name="work_phone" type="text" value="{{ old('work_phone') }}" class="erp-input" placeholder="+880 2-12345678">
                    </div>
                    <div>
                        <label class="erp-label" for="work_mobile">Work mobile</label>
                        <input id="work_mobile" name="work_mobile" type="text" value="{{ old('work_mobile') }}" class="erp-input" placeholder="+880 1XXX-XXXXXX">
                    </div>
                    <div>
                        <label class="erp-label" for="blood_group">Blood group</label>
                        <select id="blood_group" name="blood_group" class="erp-input">
                            <option value="">Select blood group</option>
                            @foreach(\App\Models\Employee::BLOOD_GROUPS as $group)
                                <option value="{{ $group }}" @selected(old('blood_group') === $group)>{{ $group }}</option>
                            @endforeach
                        </select>
                        @error('blood_group')<p class="mt-1 text-sm text-error-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <div class="mb-2 flex items-center justify-between gap-3">
                            <label class="erp-label mb-0">Badges</label>
                            <a href="{{ route('admin.badges.index') }}" class="text-xs font-medium text-brand-600 hover:underline">Manage badges</a>
                        </div>
                        @php $selectedBadges = array_map('intval', (array) old('badge_ids', [])); @endphp
                        @if($badges->isEmpty())
                            <p class="rounded-xl border border-dashed border-gray-200 px-4 py-3 text-sm text-gray-500 dark:border-gray-700">No active badges yet. Add them under Badges, then choose them here.</p>
                        @else
                            <div class="grid gap-3 sm:grid-cols-2">
                                @foreach($badges as $badge)
                                    @php $badgeColor = $badge->color ?: '#5f4bff'; @endphp
                                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-gray-200 bg-white px-3 py-3 transition hover:border-brand-300 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50 dark:border-gray-700 dark:bg-gray-950 dark:has-[:checked]:border-brand-400 dark:has-[:checked]:bg-brand-500/10">
                                        <input type="checkbox" name="badge_ids[]" value="{{ $badge->id }}" class="rounded border-gray-300 text-brand-600 focus:ring-brand-500" @checked(in_array($badge->id, $selectedBadges, true))>
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-sm font-bold text-white" style="background: {{ $badgeColor }}">{{ mb_substr($badge->name, 0, 1) }}</span>
                                        <span class="min-w-0">
                                            <span class="block truncate text-sm font-medium text-gray-900 dark:text-white">{{ $badge->name }}</span>
                                            @if($badge->description)
                                                <span class="block truncate text-xs text-gray-500">{{ $badge->description }}</span>
                                            @endif
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        @endif
                        @error('badge_ids')<p class="mt-1 text-sm text-error-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="erp-label" for="photo">Profile photo</label>
                        <input id="photo" name="photo" type="file" accept="image/*" class="erp-input">
                        @error('photo')<p class="mt-1 text-sm text-error-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="erp-label" for="cv">CV</label>
                        <input id="cv" name="cv" type="file" accept=".pdf,.doc,.docx" class="erp-input">
                        @error('cv')<p class="mt-1 text-sm text-error-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="flex items-start gap-3 border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-sm font-bold text-white">02</span>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Job</h2>
                    <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">
                        Lists come from HR master.
                        <a href="{{ route('admin.hr-master.index') }}" class="font-medium text-brand-600 hover:underline">Add a missing option</a>.
                    </p>
                </div>
            </div>
            <div class="space-y-5 p-6">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="erp-label" for="department">Department</label>
                        <select id="department" name="department" class="erp-input" @change="refreshCode()">
                            <option value="">Select department</option>
                            @foreach($departments as $department)
                                <option value="{{ $department }}" @selected(old('department') === $department)>{{ $department }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="erp-label" for="job_position">Position</label>
                        <select id="job_position" name="job_position" class="erp-input">
                            <option value="">Select position</option>
                            @foreach($jobPositions as $jobPosition)
                                <option value="{{ $jobPosition }}" @selected(old('job_position') === $jobPosition)>{{ $jobPosition }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="erp-label" for="work_zone">Work zone</label>
                        <select id="work_zone" name="work_zone" class="erp-input">
                            <option value="">Select work zone</option>
                            @foreach($workZones as $workZone)
                                <option value="{{ $workZone }}" @selected(old('work_zone') === $workZone)>{{ $workZone }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="flex flex-col gap-3 border-b border-gray-100 px-6 py-4 dark:border-gray-800 sm:flex-row sm:items-start sm:justify-between">
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-sm font-bold text-white">03</span>
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Contract</h2>
                        <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">Turn this off to save the profile only. The contract can be added later.</p>
                    </div>
                </div>
                    <button type="button"
                            class="inline-flex shrink-0 items-center gap-2 rounded-full border px-3 py-1.5 text-sm font-medium"
                            :class="includeContract ? 'border-brand-500 bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-300' : 'border-gray-200 text-gray-500 dark:border-gray-700'"
                            @click="toggleContract()"
                            :aria-pressed="includeContract">
                        <span class="h-2 w-2 rounded-full" :class="includeContract ? 'bg-brand-500' : 'bg-gray-300'"></span>
                        <span x-text="includeContract ? 'Contract included' : 'Skip contract'"></span>
                    </button>
            </div>
            <div class="space-y-5 p-6">
                <div class="grid gap-4 sm:grid-cols-2" x-show="includeContract" x-cloak>
                    <div class="sm:col-span-2">
                        <p class="rounded-xl border border-dashed border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-600 dark:border-gray-700 dark:bg-gray-950/40 dark:text-gray-300">
                            Contract reference is assigned automatically when you save. Next number: <span class="font-semibold text-gray-900 dark:text-white">{{ \App\Models\EmployeeContract::nextReference() }}</span>
                        </p>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="erp-label" for="contract_template_id">Contract template</label>
                        @php
                            $contractTemplates = \App\Models\ContractTemplate::query()->orderByDesc('is_default')->orderBy('name')->get();
                            $selectedTemplate = old('contract_template_id', $contractTemplates->firstWhere('is_default', true)?->id);
                        @endphp
                        <select id="contract_template_id" name="contract_template_id" class="erp-input">
                            @foreach($contractTemplates as $template)
                                <option value="{{ $template->id }}" @selected((string) $selectedTemplate === (string) $template->id)>{{ $template->name }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-gray-500">The employee's contract paper uses this wording. You can print it in English or Bangla.</p>
                    </div>
                    <div>
                        <label class="erp-label" for="status">Status</label>
                        <select id="status" name="status" class="erp-input">
                            @foreach(['active' => 'Active', 'on_hold' => 'On hold', 'ended' => 'Ended'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', 'active') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="erp-label" for="start_date">Start date <span class="text-error-500">*</span></label>
                        <input id="start_date" name="start_date" type="text" value="{{ $startDefault }}" class="erp-input js-erp-date" data-erp-date="start" autocomplete="off" placeholder="Select a date">
                        @error('start_date')<p class="mt-1 text-sm text-error-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="erp-label" for="end_date">End date</label>
                        <input id="end_date" name="end_date" type="text" value="{{ old('end_date') }}" class="erp-input js-erp-date" data-erp-date="end" autocomplete="off" placeholder="Open-ended if empty">
                        <p class="mt-1 text-xs text-gray-500">Leave empty for an open-ended contract. End date cannot be before the start date.</p>
                        @error('end_date')<p class="mt-1 text-sm text-error-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="erp-label" for="working_schedule">Working schedule</label>
                        <select id="working_schedule" name="working_schedule" class="erp-input">
                            <option value="">Select a schedule</option>
                            @foreach($workingSchedules as $schedule)
                                <option value="{{ $schedule }}" @selected(old('working_schedule') === $schedule)>{{ $schedule }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-gray-500">Standard schedules are kept in <a href="{{ route('admin.hr-master.index') }}" class="font-medium text-brand-600 hover:underline">HR master</a>.</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900" x-show="includeContract" x-cloak>
            <div class="flex flex-col gap-2 border-b border-gray-100 px-6 py-4 dark:border-gray-800 sm:flex-row sm:items-start sm:justify-between">
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-sm font-bold text-white">04</span>
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Pay</h2>
                        <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">Gross is split from HR master. Daily allowance sits on top of that split. Bonus lines are yearly, not part of the monthly total.</p>
                    </div>
                </div>
                <a href="{{ route('admin.hr-master.index') }}" class="text-sm font-medium text-brand-600 hover:underline">Edit salary rules</a>
            </div>
            <div class="space-y-5 p-6">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="erp-label" for="gross_salary">Gross monthly salary</label>
                        <input id="gross_salary" name="gross_salary" type="number" step="0.01" min="0" value="{{ old('gross_salary') }}" class="erp-input" placeholder="0.00">
                        @error('gross_salary')<p class="mt-1 text-sm text-error-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="erp-label" for="dearness_allowance">Daily allowance (DA)</label>
                        <input id="dearness_allowance" name="dearness_allowance" type="number" step="0.01" min="0" value="{{ old('dearness_allowance') }}" class="erp-input" placeholder="0.00">
                        <p class="mt-1 text-xs text-gray-500">Monthly amount, separate from a one-off allowance claim.</p>
                        @error('dearness_allowance')<p class="mt-1 text-sm text-error-600">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div id="salary-preview" class="hidden overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700">
                    <table class="w-full text-sm">
                        <tbody id="salary-preview-body" class="divide-y divide-gray-100 dark:divide-gray-800"></tbody>
                    </table>
                </div>
                <script type="application/json" id="payroll-rules">@json($payrollRulesJson)</script>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="flex flex-col gap-3 border-b border-gray-100 px-6 py-4 dark:border-gray-800 sm:flex-row sm:items-start sm:justify-between">
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-sm font-bold text-white">05</span>
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Allowance claim</h2>
                        <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">Optional one-off claim. This is not the monthly DA on the contract. It is saved as submitted.</p>
                    </div>
                </div>
                    <button type="button"
                            class="inline-flex shrink-0 items-center gap-2 rounded-full border px-3 py-1.5 text-sm font-medium"
                            :class="includeAllowance ? 'border-brand-500 bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-300' : 'border-gray-200 text-gray-500 dark:border-gray-700'"
                            @click="includeAllowance = !includeAllowance"
                            :aria-pressed="includeAllowance">
                        <span class="h-2 w-2 rounded-full" :class="includeAllowance ? 'bg-brand-500' : 'bg-gray-300'"></span>
                        <span x-text="includeAllowance ? 'Claim included' : 'Skip claim'"></span>
                    </button>
            </div>
            <div class="space-y-5 p-6">
                <div class="grid gap-4 sm:grid-cols-2" x-show="includeAllowance" x-cloak>
                    <div>
                        <label class="erp-label" for="allowance_date">Date <span class="text-error-500">*</span></label>
                        <input id="allowance_date" name="allowance_date" type="text" value="{{ old('allowance_date', now()->format('Y-m-d')) }}" class="erp-input js-erp-date" autocomplete="off" placeholder="Select a date">
                        @error('allowance_date')<p class="mt-1 text-sm text-error-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="erp-label" for="allowance_type">Type</label>
                        <select id="allowance_type" name="allowance_type" class="erp-input">
                            @foreach(['TA' => 'TA (travel)', 'DA' => 'DA (daily)', 'BONUS' => 'Bonus', 'OTHER' => 'Other'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('allowance_type', 'TA') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="erp-label" for="allowance_amount">Amount <span class="text-error-500">*</span></label>
                        <input id="allowance_amount" name="allowance_amount" type="number" step="0.01" min="0" value="{{ old('allowance_amount') }}" class="erp-input" placeholder="0.00">
                        @error('allowance_amount')<p class="mt-1 text-sm text-error-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="erp-label" for="allowance_description">Note</label>
                        <input id="allowance_description" name="allowance_description" type="text" value="{{ old('allowance_description') }}" class="erp-input" placeholder="Short note">
                    </div>
                </div>
            </div>
        </section>

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm text-error-600" x-show="clientError" x-cloak x-text="clientError"></p>
            <div class="flex items-center justify-end gap-2 sm:ml-auto">
                <a href="{{ route('admin.employees.index') }}" class="erp-btn-secondary">Cancel</a>
                <button type="submit" class="erp-btn-primary">Save employee</button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    function hireWizard(initial) {
        return {
            step: initial.step || 'person',
            includeContract: !!initial.includeContract,
            includeAllowance: !!initial.includeAllowance,
            clientError: '',
            codeMap: initial.codeMap || {},
            employeeCode: initial.employeeCode || '',
            init() {
                this.refreshCode();
            },
            refreshCode() {
                const department = document.getElementById('department')?.value || '';
                this.employeeCode = this.codeMap[department] || this.codeMap[''] || this.employeeCode;
            },
            steps() {
                const list = [
                    { id: 'person', label: 'Person' },
                    { id: 'job', label: 'Job' },
                    { id: 'contract', label: 'Contract' },
                ];
                if (this.includeContract) {
                    list.push({ id: 'pay', label: 'Pay' });
                }
                list.push({ id: 'allowance', label: 'Allowance claim' });
                return list;
            },
            currentIndex() {
                return this.steps().findIndex((item) => item.id === this.step);
            },
            isFirst() {
                return this.currentIndex() <= 0;
            },
            isLast() {
                return this.currentIndex() === this.steps().length - 1;
            },
            jump(id) {
                const target = this.steps().findIndex((item) => item.id === id);
                if (target >= 0 && target <= this.currentIndex()) {
                    this.clientError = '';
                    this.step = id;
                }
            },
            back() {
                const list = this.steps();
                const index = this.currentIndex();
                if (index > 0) {
                    this.clientError = '';
                    this.step = list[index - 1].id;
                }
            },
            next() {
                if (!this.validCurrent()) {
                    return;
                }
                const list = this.steps();
                const index = this.currentIndex();
                if (index < list.length - 1) {
                    this.step = list[index + 1].id;
                }
            },
            toggleContract() {
                this.includeContract = !this.includeContract;
                if (!this.includeContract && this.step === 'pay') {
                    this.step = 'contract';
                }
            },
            fieldValue(id) {
                return (document.getElementById(id)?.value || '').trim();
            },
            validCurrent() {
                this.clientError = '';
                if (this.fieldValue('name') === '') {
                    this.clientError = 'Enter the employee name.';
                    document.getElementById('name')?.focus();
                    return false;
                }
                if (this.includeContract && this.fieldValue('start_date') === '') {
                    this.clientError = 'Choose a contract start date, or skip the contract.';
                    return false;
                }
                if (this.includeAllowance) {
                    if (this.fieldValue('allowance_date') === '') {
                        this.clientError = 'Choose the allowance date, or skip the claim.';
                        return false;
                    }
                    if (this.fieldValue('allowance_amount') === '') {
                        this.clientError = 'Enter the allowance amount, or skip the claim.';
                        document.getElementById('allowance_amount')?.focus();
                        return false;
                    }
                }
                return true;
            },
            onSubmit(event) {
                if (!this.validCurrent()) {
                    event.preventDefault();
                }
            },
        };
    }

    document.addEventListener('DOMContentLoaded', function () {
        const startInput = document.getElementById('start_date');
        const endInput = document.getElementById('end_date');
        const allowanceInput = document.getElementById('allowance_date');
        let endPicker = null;

        function mountPicker(input, extra) {
            if (!input || !window.flatpickr) {
                return null;
            }
            return window.flatpickr(input, Object.assign({
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'd M Y',
                allowInput: false,
                disableMobile: true,
                onReady(_dates, _str, instance) {
                    if (instance.altInput) {
                        instance.altInput.className = input.className;
                    }
                },
            }, extra || {}));
        }

        mountPicker(startInput, {
            onChange(_dates, value) {
                if (endPicker) {
                    endPicker.set('minDate', value || null);
                }
            },
        });
        endPicker = mountPicker(endInput, {
            minDate: startInput?.value || null,
        });
        mountPicker(allowanceInput);

        const grossInput = document.getElementById('gross_salary');
        const daInput = document.getElementById('dearness_allowance');
        const salaryPreview = document.getElementById('salary-preview');
        const salaryBody = document.getElementById('salary-preview-body');
        const rulesNode = document.getElementById('payroll-rules');
        const rules = rulesNode ? JSON.parse(rulesNode.textContent || '[]') : [];

        function money(value) {
            return 'BDT ' + Math.round(value).toLocaleString('en-US');
        }

        function rule(code, fallbackPercent) {
            return rules.find((row) => row.code === code) || { percent: fallbackPercent, times_per_year: 1, name: code };
        }

        function updateCompensation() {
            const gross = parseFloat(grossInput?.value) || 0;
            const da = parseFloat(daInput?.value) || 0;
            if (!salaryBody || !salaryPreview) return;
            if (gross <= 0 && da <= 0) {
                salaryPreview.classList.add('hidden');
                return;
            }
            const basic = gross * (parseFloat(rule('basic', 50).percent) || 0) / 100;
            const house = gross * (parseFloat(rule('house', 25).percent) || 0) / 100;
            const medical = gross * (parseFloat(rule('medical', 15).percent) || 0) / 100;
            const conveyance = gross * (parseFloat(rule('conveyance', 10).percent) || 0) / 100;
            const festivalRule = rule('festival', 100);
            const festivalTimes = parseInt(festivalRule.times_per_year || 2, 10);
            const festival = basic * (parseFloat(festivalRule.percent) || 0) / 100 * festivalTimes;
            const rows = [
                ['Basic salary', basic],
                ['House allowance', house],
                ['Medical allowance', medical],
                ['Conveyance', conveyance],
            ];
            rules.filter((row) => row.group === 'salary_split' && !['basic', 'house', 'medical', 'conveyance'].includes(row.code)).forEach((row) => {
                rows.push([row.name, gross * (parseFloat(row.percent) || 0) / 100]);
            });
            const monthly = rows.reduce((sum, row) => sum + row[1], 0) + da;
            rows.push(['Daily allowance (DA)', da]);
            rows.push(['Monthly total', monthly]);
            rules.filter((row) => row.group === 'bonus' && row.code !== 'festival').forEach((row) => {
                const times = parseInt(row.times_per_year || 1, 10);
                rows.push([row.name + ' (' + times + '× / year)', basic * (parseFloat(row.percent) || 0) / 100 * times]);
            });
            rows.push(['Festival bonus (' + festivalTimes + '× / year)', festival]);
            salaryBody.innerHTML = rows.map(([label, amount], index) => `
                <tr class="${label.indexOf('Monthly total') === 0 ? 'bg-gray-50 font-semibold dark:bg-gray-800/60' : ''}">
                    <td class="px-4 py-2 text-gray-700 dark:text-gray-200">${label}</td>
                    <td class="px-4 py-2 text-right text-gray-900 dark:text-white">${money(amount)}</td>
                </tr>
            `).join('');
            salaryPreview.classList.remove('hidden');
        }

        if (grossInput) grossInput.addEventListener('input', updateCompensation);
        if (daInput) daInput.addEventListener('input', updateCompensation);
        updateCompensation();
    });
</script>
@endpush
