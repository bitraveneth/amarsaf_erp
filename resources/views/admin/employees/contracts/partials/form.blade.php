<div class="space-y-10">
    <!-- Basic Details Section -->
    <div class="space-y-6">
        <div class="flex items-center gap-3">
            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-brand-100 to-brand-50 dark:from-brand-900/30 dark:to-brand-800/30">
                <svg class="h-4 w-4 text-brand-700 dark:text-brand-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                </svg>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Basic Details</h3>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pl-11">
            <!-- Contract Reference -->
            <div class="space-y-2">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    Contract Reference
                </label>
                @if(!empty($contract->reference))
                    <input type="text" id="reference" name="reference" value="{{ $contract->reference }}" readonly
                           class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm font-medium text-gray-900 dark:border-gray-700 dark:bg-gray-800/80 dark:text-white">
                @else
                    <p class="rounded-xl border border-dashed border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-600 dark:border-gray-700 dark:bg-gray-800/50 dark:text-gray-300">
                        Assigned when you save. Next number: <span class="font-semibold text-gray-900 dark:text-white">{{ \App\Models\EmployeeContract::nextReference() }}</span>
                    </p>
                @endif
            </div>

            <!-- Status -->
            <div class="space-y-2">
                <label for="status" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    Contract Status <span class="text-error-500">*</span>
                </label>
                <div class="relative group">
                    <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                        <svg class="h-5 w-5 text-gray-400 group-focus-within:text-brand-500 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    @php
                        $currentStatus = old('status', $contract->status ?? 'active');
                    @endphp
                    <select id="status" 
                            name="status"
                            class="w-full rounded-xl border border-gray-200 bg-white/50 pl-10 pr-10 py-3 text-sm text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800/50 dark:text-white appearance-none transition-all">
                        <option value="active" {{ $currentStatus === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="on_hold" {{ $currentStatus === 'on_hold' ? 'selected' : '' }}>On Hold</option>
                        <option value="ended" {{ $currentStatus === 'ended' ? 'selected' : '' }}>Ended</option>
                    </select>
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                        <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </div>
                </div>
                <div id="status-preview" class="mt-1 hidden">
                    @php
                        $statusColors = [
                            'active' => 'bg-success-100 text-success-700 dark:bg-success-500/20 dark:text-success-400',
                            'on_hold' => 'bg-orange-100 text-orange-700 dark:bg-orange-500/20 dark:text-orange-400',
                            'ended' => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-400',
                        ];
                        $statusColor = $statusColors[$currentStatus] ?? 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-400';
                    @endphp
                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium {{ $statusColor }}">
                        <span class="h-1.5 w-1.5 rounded-full 
                            {{ $currentStatus === 'active' ? 'bg-success-500' : 
                               ($currentStatus === 'on_hold' ? 'bg-orange-500' : 'bg-gray-500') }}">
                        </span>
                        {{ ucfirst(str_replace('_', ' ', $currentStatus)) }}
                    </span>
                </div>
                @error('status')
                    <p class="text-sm text-error-600 dark:text-error-500">{{ $message }}</p>
                @enderror
            </div>

            @php
                $contractTemplates = \App\Models\ContractTemplate::query()->orderByDesc('is_default')->orderBy('name')->get();
                $selectedTemplate = old('contract_template_id', $contract->contract_template_id ?? $contractTemplates->firstWhere('is_default', true)?->id);
            @endphp
            <div class="space-y-2 md:col-span-2">
                <label for="contract_template_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Contract template</label>
                <select id="contract_template_id" name="contract_template_id"
                        class="w-full rounded-xl border border-gray-200 bg-white/50 px-4 py-3 text-sm text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800/50 dark:text-white">
                    @foreach($contractTemplates as $template)
                        <option value="{{ $template->id }}" @selected((string) $selectedTemplate === (string) $template->id)>
                            {{ $template->name }}@if($template->is_default) · Default @endif
                        </option>
                    @endforeach
                </select>
                <p class="text-xs text-gray-500">The printed paper uses this wording. Edit the template and every contract on it changes. Names, dates, and pay still come from this contract.</p>
                @error('contract_template_id')
                    <p class="text-sm text-error-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>

    <!-- Period & Schedule Section -->
    <div class="space-y-6">
        <div class="flex items-center gap-3">
            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-brand-100 to-brand-50 dark:from-brand-900/30 dark:to-brand-800/30">
                <svg class="h-4 w-4 text-brand-700 dark:text-brand-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                </svg>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Period & Schedule</h3>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pl-11">
            <!-- Start Date -->
            <div class="space-y-2">
                <label for="start_date" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    Start Date <span class="text-error-500">*</span>
                </label>
                <div class="relative group">
                    <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                        <svg class="h-5 w-5 text-gray-400 group-focus-within:text-brand-500 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                    </div>
                    @php
                        $startDefault = $contract->start_date ? $contract->start_date->format('Y-m-d') : now()->format('Y-m-d');
                    @endphp
                    <input type="date" 
                           id="start_date" 
                           name="start_date" 
                           value="{{ old('start_date', $startDefault) }}" 
                           required
                           class="w-full rounded-xl border border-gray-200 bg-white/50 pl-10 pr-4 py-3 text-sm text-gray-900 placeholder-gray-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800/50 dark:text-white dark:placeholder-gray-500 transition-all">
                </div>
                @error('start_date')
                    <p class="text-sm text-error-600 dark:text-error-500">{{ $message }}</p>
                @enderror
            </div>

            <!-- End Date -->
            <div class="space-y-2">
                <label for="end_date" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    End Date
                </label>
                <div class="relative group">
                    <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                        <svg class="h-5 w-5 text-gray-400 group-focus-within:text-brand-500 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <input type="date" 
                           id="end_date" 
                           name="end_date" 
                           value="{{ old('end_date', optional($contract->end_date)->format('Y-m-d')) }}"
                           class="w-full rounded-xl border border-gray-200 bg-white/50 pl-10 pr-4 py-3 text-sm text-gray-900 placeholder-gray-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800/50 dark:text-white dark:placeholder-gray-500 transition-all">
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Leave blank for open-ended contracts</p>
                @error('end_date')
                    <p class="text-sm text-error-600 dark:text-error-500">{{ $message }}</p>
                @enderror
            </div>

            <!-- Date Range Preview -->
            <div class="md:col-span-2 -mt-2">
                <div id="contract-date-preview" class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                    <!-- Dynamically updated via JavaScript -->
                </div>
            </div>

            <!-- Working Schedule (Full Width) -->
            <div class="md:col-span-2 space-y-2">
                <label for="working_schedule" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    Working Schedule
                </label>
                <div class="relative group">
                    <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                        <svg class="h-5 w-5 text-gray-400 group-focus-within:text-brand-500 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <select id="working_schedule"
                            name="working_schedule"
                            class="w-full rounded-xl border border-gray-200 bg-white/50 pl-10 pr-4 py-3 text-sm text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800/50 dark:text-white">
                        <option value="">Select a schedule</option>
                        @foreach($workingSchedules ?? [] as $schedule)
                            <option value="{{ $schedule }}" @selected(old('working_schedule', $contract->working_schedule ?? '') === $schedule)>{{ $schedule }}</option>
                        @endforeach
                    </select>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Choose a schedule from HR master.
                </p>
                @error('working_schedule')
                    <p class="text-sm text-error-600 dark:text-error-500">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>

    @php
        $salaryRules = \App\Models\PayrollComponent::query()->where('is_active', true)->orderBy('sort_order')->get();
        $payrollRulesJson = $salaryRules->map(function ($row) {
            return [
                'code' => $row->code,
                'name' => $row->name,
                'group' => $row->group,
                'percent' => (float) $row->percent,
                'times_per_year' => $row->times_per_year,
            ];
        })->values();
        $grossValue = old('gross_salary', $contract->gross_salary ?? '');
    @endphp
    <div class="space-y-6">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-brand-100 to-brand-50 dark:from-brand-900/30 dark:to-brand-800/30">
                    <svg class="h-4 w-4 text-brand-700 dark:text-brand-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33" />
                    </svg>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Salary & allowances</h3>
            </div>
            <a href="{{ route('admin.hr-master.index') }}" class="text-sm font-medium text-brand-600 hover:underline">Edit salary rules</a>
        </div>

        <div class="grid grid-cols-1 gap-6 pl-11 md:grid-cols-2">
            <div class="space-y-2">
                <label for="gross_salary" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Gross monthly salary</label>
                <div class="relative">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                        <span class="text-sm font-medium text-gray-500">BDT</span>
                    </div>
                    <input type="number" id="gross_salary" name="gross_salary" step="0.01" min="0"
                           value="{{ $grossValue }}"
                           placeholder="0.00"
                           class="w-full rounded-xl border border-gray-200 bg-white/50 py-3 pl-12 pr-4 text-sm text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800/50 dark:text-white">
                </div>
                <p class="text-xs text-gray-500">Split into basic, house, medical, and conveyance from HR master.</p>
                @error('gross_salary')
                    <p class="text-sm text-error-600">{{ $message }}</p>
                @enderror
            </div>
            <div class="space-y-2">
                <label for="dearness_allowance" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Daily allowance (DA)</label>
                <div class="relative">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                        <span class="text-sm font-medium text-gray-500">BDT</span>
                    </div>
                    <input type="number" id="dearness_allowance" name="dearness_allowance" step="0.01" min="0"
                           value="{{ old('dearness_allowance', $contract->dearness_allowance ?? '') }}"
                           placeholder="0.00"
                           class="w-full rounded-xl border border-gray-200 bg-white/50 py-3 pl-12 pr-4 text-sm text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800/50 dark:text-white">
                </div>
                <p class="text-xs text-gray-500">Monthly DA, on top of the salary split.</p>
                @error('dearness_allowance')
                    <p class="text-sm text-error-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div id="salary-preview" class="hidden pl-11">
            <div class="overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700">
                <table class="w-full text-sm">
                    <tbody id="salary-preview-body" class="divide-y divide-gray-100 dark:divide-gray-800"></tbody>
                </table>
            </div>
        </div>
        <script type="application/json" id="payroll-rules">@json($payrollRulesJson)</script>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Contract Date Preview
    const startDateInput = document.getElementById('start_date');
    const endDateInput = document.getElementById('end_date');
    const datePreview = document.getElementById('contract-date-preview');
    
    function updateDatePreview() {
        if (startDateInput?.value) {
            const start = new Date(startDateInput.value);
            const startFormatted = start.toLocaleDateString('en-US', { day: 'numeric', month: 'short', year: 'numeric' });
            
            if (endDateInput?.value) {
                const end = new Date(endDateInput.value);
                const endFormatted = end.toLocaleDateString('en-US', { day: 'numeric', month: 'short', year: 'numeric' });
                const diffTime = Math.abs(end - start);
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
                
                datePreview.innerHTML = `
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1.5 text-xs font-medium text-brand-700 dark:bg-brand-900/30 dark:text-brand-400">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                        </svg>
                        ${startFormatted} → ${endFormatted}
                        <span class="ml-1 font-semibold">(${diffDays} ${diffDays === 1 ? 'day' : 'days'})</span>
                    </span>
                `;
            } else {
                datePreview.innerHTML = `
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1.5 text-xs font-medium text-brand-700 dark:bg-brand-900/30 dark:text-brand-400">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                        </svg>
                        ${startFormatted} → Open-ended
                        <span class="ml-1 font-semibold">(No end date)</span>
                    </span>
                `;
            }
        } else {
            datePreview.innerHTML = '';
        }
    }

    // Status Preview
    const statusSelect = document.getElementById('status');
    const statusPreview = document.getElementById('status-preview');
    
    function updateStatusPreview() {
        if (statusSelect) {
            const selectedOption = statusSelect.options[statusSelect.selectedIndex];
            const value = selectedOption.value;
            let colorClass = '';
            let dotColor = '';
            
            switch(value) {
                case 'active':
                    colorClass = 'bg-success-100 text-success-700 dark:bg-success-500/20 dark:text-success-400';
                    dotColor = 'bg-success-500';
                    break;
                case 'on_hold':
                    colorClass = 'bg-orange-100 text-orange-700 dark:bg-orange-500/20 dark:text-orange-400';
                    dotColor = 'bg-orange-500';
                    break;
                default:
                    colorClass = 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-400';
                    dotColor = 'bg-gray-500';
            }
            
            statusPreview.innerHTML = `
                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium ${colorClass}">
                    <span class="h-1.5 w-1.5 rounded-full ${dotColor}"></span>
                    ${selectedOption.text}
                </span>
            `;
            statusPreview.classList.remove('hidden');
        }
    }

    const grossInput = document.getElementById('gross_salary');
    const daInput = document.getElementById('dearness_allowance');
    const salaryPreview = document.getElementById('salary-preview');
    const salaryBody = document.getElementById('salary-preview-body');
    const rulesNode = document.getElementById('payroll-rules');
    const rules = rulesNode ? JSON.parse(rulesNode.textContent || '[]') : [];

    function money(value) {
        return `BDT ${Math.round(value).toLocaleString('en-US')}`;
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
            ['Daily allowance (DA)', da],
            ['Monthly total', basic + house + medical + conveyance + da],
            [`Festival bonus (${festivalTimes}×)`, festival],
        ];
        rules.filter((row) => row.group === 'bonus' && row.code !== 'festival').forEach((row) => {
            const times = parseInt(row.times_per_year || 1, 10);
            rows.push([`${row.name} (${times}×)`, basic * (parseFloat(row.percent) || 0) / 100 * times]);
        });

        salaryBody.innerHTML = rows.map(([label, amount], index) => `
            <tr class="${index === 5 ? 'bg-gray-50 font-semibold dark:bg-gray-800/60' : ''}">
                <td class="px-4 py-2 text-gray-700 dark:text-gray-200">${label}</td>
                <td class="px-4 py-2 text-right text-gray-900 dark:text-white">${money(amount)}</td>
            </tr>
        `).join('');
        salaryPreview.classList.remove('hidden');
    }

    // Event Listeners
    if (startDateInput) startDateInput.addEventListener('change', updateDatePreview);
    if (endDateInput) endDateInput.addEventListener('change', updateDatePreview);
    
    if (statusSelect) {
        statusSelect.addEventListener('change', updateStatusPreview);
        updateStatusPreview();
    }
    
    if (grossInput) grossInput.addEventListener('input', updateCompensation);
    if (daInput) daInput.addEventListener('input', updateCompensation);
    
    // Initial updates
    if (startDateInput?.value) updateDatePreview();
    updateCompensation();
});
</script>
@endpush