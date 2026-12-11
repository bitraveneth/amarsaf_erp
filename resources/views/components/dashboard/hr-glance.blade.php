@props([
    'hr' => [],
])

@php
    $onLeave = (int) ($hr['on_leave_today'] ?? 0);
    $pendingOvertime = (int) ($hr['pending_overtime'] ?? 0);
    $payrollRuns = (int) ($hr['payroll_runs'] ?? 0);

    $cards = [
        [
            'label' => 'On leave today',
            'numeric' => number_format($onLeave),
            'caption' => 'Approved leave covering today',
            'href' => route('admin.leaves.index'),
            'tone' => 'blue',
            'icon' => 'users',
            'valueTone' => 'neutral',
        ],
        [
            'label' => 'Pending overtime',
            'numeric' => number_format($pendingOvertime),
            'caption' => 'Entries awaiting approval',
            'href' => route('admin.overtime.index'),
            'tone' => 'orange',
            'icon' => 'clock',
            'valueTone' => $pendingOvertime > 0 ? 'warning' : 'neutral',
        ],
        [
            'label' => 'Payroll runs MTD',
            'numeric' => number_format($payrollRuns),
            'caption' => 'Salary distributions this month',
            'href' => route('admin.reports.payroll'),
            'tone' => 'purple',
            'icon' => 'bills',
            'valueTone' => 'neutral',
        ],
    ];
@endphp

<section {{ $attributes->merge(['class' => 'dash-insights-section']) }}>
    <x-dashboard.section-header
        title="Team & HR"
        description="Leave, overtime approvals, and payroll activity this month."
        class="mb-5"
    >
        <x-slot:actions>
            <a href="{{ route('admin.employees.index') }}" class="erp-btn-secondary !px-3 !py-1.5 !text-xs">Employees</a>
        </x-slot:actions>
    </x-dashboard.section-header>

    <x-dashboard.snapshot-kpis :cards="$cards" :show-header="false" />
</section>
