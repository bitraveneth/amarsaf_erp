<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContractTemplate;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\HrOrgOption;
use App\Models\PayrollComponent;
use App\Support\Documents\CompanyDocumentContext;
use Illuminate\Http\Request;

class EmployeeContractController extends Controller
{
    private const VALID_STATUSES = [
        EmployeeContract::STATUS_ACTIVE,
        EmployeeContract::STATUS_ON_HOLD,
        EmployeeContract::STATUS_ENDED,
    ];

    public function all()
    {
        $contracts = EmployeeContract::with('employee')
            ->orderByDesc('start_date')
            ->paginate(20);

        return view('admin.employees.contracts.all', compact('contracts'));
    }

    public function show(EmployeeContract $contract)
    {
        $contract->load(['employee', 'template']);

        return view('admin.employees.contracts.show', compact('contract'));
    }

    public function paper(Request $request, EmployeeContract $contract)
    {
        $contract->load(['employee', 'template']);
        $lang = $request->query('lang') === 'bn' ? 'bn' : 'en';
        $template = $contract->template ?: ContractTemplate::query()->where('is_default', true)->first();
        $body = $template ? $template->render($contract, $lang) : '';
        $company = CompanyDocumentContext::make();

        return view('admin.employees.contracts.paper', compact('contract', 'template', 'lang', 'body', 'company'));
    }

    public function createGlobal()
    {
        $employees = Employee::orderBy('name')->get();

        $workingSchedules = $this->scheduleOptions();

        return view('admin.employees.contracts.create_global', [
            'employees' => $employees,
            'contract' => new EmployeeContract(),
            'workingSchedules' => $workingSchedules,
        ]);
    }

    public function storeGlobal(Request $request)
    {
        $data = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'reference' => 'nullable|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'working_schedule' => 'nullable|string|max:255',
            'gross_salary' => 'nullable|numeric|min:0',
            'dearness_allowance' => 'nullable|numeric|min:0',
            'status' => 'required|in:' . implode(',', self::VALID_STATUSES),
            'contract_template_id' => 'nullable|exists:contract_templates,id',
        ]);

        if (blank($data['reference'] ?? null)) {
            $data['reference'] = EmployeeContract::nextReference();
        }
        $data = $this->withTemplate($data);

        $employee = Employee::findOrFail($data['employee_id']);
        $payload = $this->applySalaryStructure(collect($data)->except('employee_id')->all());
        $employee->contracts()->create($payload);

        return redirect()
            ->route('admin.contracts.index')
            ->with('status', 'Contract created.');
    }

    public function index(Employee $employee)
    {
        $contracts = $employee->contracts()->orderByDesc('start_date')->paginate(12);

        return view('admin.employees.contracts.index', compact('employee', 'contracts'));
    }

    public function create(Employee $employee)
    {
        $workingSchedules = $this->scheduleOptions();

        return view('admin.employees.contracts.create', [
            'employee' => $employee,
            'contract' => new EmployeeContract(),
            'workingSchedules' => $workingSchedules,
        ]);
    }

    public function store(Request $request, Employee $employee)
    {
        $data = $this->validated($request);

        $employee->contracts()->create($data);

        return redirect()
            ->route('admin.employees.contracts.index', $employee)
            ->with('status', 'Contract created.');
    }

    public function edit(Employee $employee, EmployeeContract $contract)
    {
        if ($contract->employee_id !== $employee->id) {
            abort(404);
        }

        $workingSchedules = $this->scheduleOptions($contract->working_schedule);

        return view('admin.employees.contracts.edit', compact('employee', 'contract', 'workingSchedules'));
    }

    public function update(Request $request, Employee $employee, EmployeeContract $contract)
    {
        if ($contract->employee_id !== $employee->id) {
            abort(404);
        }

        $data = $this->validated($request);

        $contract->update($data);

        return redirect()
            ->route('admin.employees.contracts.index', $employee)
            ->with('status', 'Contract updated.');
    }

    public function destroy(Employee $employee, EmployeeContract $contract)
    {
        if ($contract->employee_id !== $employee->id) {
            abort(404);
        }

        return redirect()
            ->route('admin.employees.contracts.index', $employee)
            ->withErrors([
                'contract' => 'Employee contract history cannot be deleted. End or correct the contract instead.',
            ]);
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'reference' => 'nullable|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'working_schedule' => 'nullable|string|max:255',
            'gross_salary' => 'nullable|numeric|min:0',
            'dearness_allowance' => 'nullable|numeric|min:0',
            'status' => 'required|in:' . implode(',', self::VALID_STATUSES),
            'contract_template_id' => 'nullable|exists:contract_templates,id',
        ]);

        if (blank($data['reference'] ?? null)) {
            $data['reference'] = EmployeeContract::nextReference();
        }

        return $this->applySalaryStructure($this->withTemplate($data));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function scheduleOptions(?string $current = null)
    {
        $names = collect(HrOrgOption::names(HrOrgOption::WORKING_SCHEDULE));
        if ($current && ! $names->contains($current)) {
            $names->prepend($current);
        }

        return $names->values();
    }

    protected function withTemplate(array $data): array
    {
        if (blank($data['contract_template_id'] ?? null)) {
            $data['contract_template_id'] = ContractTemplate::query()->where('is_default', true)->value('id');
        }

        return $data;
    }

    public function applySalaryStructure(array $data): array
    {
        $data['dearness_allowance'] = $data['dearness_allowance'] ?? null;

        if (! isset($data['gross_salary']) || $data['gross_salary'] === '' || $data['gross_salary'] === null) {
            unset($data['gross_salary']);

            return $data;
        }

        $gross = round((float) $data['gross_salary'], 2);
        $split = PayrollComponent::breakdown($gross);

        $data['gross_salary'] = $gross;
        $data['salary_amount'] = $split['basic'];
        $data['house_allowance'] = $split['house'];
        $data['medical_allowance'] = $split['medical'];
        $data['travel_allowance'] = $split['conveyance'];
        $data['festival_bonus'] = $split['festival'];
        $data['extra_bonuses'] = $split['extras'];
        $data['extra_splits'] = $split['split_extras'];
        $data['bonus'] = $split['bonus_total'];

        return $data;
    }
}
