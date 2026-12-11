<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\EmployeeOvertime;
use App\Models\SalaryDistribution;
use App\Services\Accounting\PayrollPostingService;
use App\Services\Accounting\PaymentInstrumentService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SalaryDistributionController extends Controller
{
    public function __construct(
        protected PayrollPostingService $payrollPosting,
        protected PaymentInstrumentService $paymentInstruments
    ) {
    }

    public function index(Request $request)
    {
        $month = $request->query('month')
            ? Carbon::parse($request->query('month').'-01')
            : Carbon::now()->startOfMonth();

        $from = $month->copy()->startOfMonth();
        $to = $month->copy()->endOfMonth();

        $query = SalaryDistribution::with(['employee', 'paymentInstrument.account'])
            ->whereBetween('period_start', [$from, $to]);

        if ($employeeId = $request->query('employee_id')) {
            $query->where('employee_id', $employeeId);
        }

        $rows = $query->orderBy('employee_id')->paginate(20)->withQueryString();

        $summaryQuery = clone $query;
        $summaryRows = $summaryQuery->get([
            'employee_id',
            'base_salary',
            'bonus',
            'ta_allowances',
            'da_allowances',
            'commission',
            'overtime_pay',
            'document_path',
            'payment_method',
        ]);

        $total = $summaryRows->sum(function ($row) {
            return (float) $row->base_salary
                + (float) $row->bonus
                + (float) $row->ta_allowances
                + (float) $row->da_allowances
                + (float) $row->commission
                + (float) $row->overtime_pay;
        });

        $employeeCount = $summaryRows->pluck('employee_id')->filter()->unique()->count();
        $averageDistribution = $employeeCount > 0 ? $total / $employeeCount : 0;
        $withDocuments = $summaryRows->filter(fn ($row) => filled($row->document_path))->count();
        $bankTransfers = $summaryRows->filter(fn ($row) => ($row->payment_method ?? 'bank') === 'bank')->count();

        $employees = Employee::orderBy('name')->get();
        $selectedEmployeeName = $employeeId
            ? $employees->firstWhere('id', (int) $employeeId)?->name
            : null;

        return view('admin.finance.salary_distributions.index', compact(
            'rows',
            'month',
            'total',
            'employees',
            'employeeCount',
            'averageDistribution',
            'withDocuments',
            'bankTransfers',
            'selectedEmployeeName'
        ));
    }

    public function create()
    {
        $defaultInstrument = $this->paymentInstruments->defaultInstrument();
        $employees = Employee::orderBy('name')->get();
        $distribution = new SalaryDistribution([
            'period_start' => now()->startOfMonth(),
            'period_end' => now()->endOfMonth(),
            'payment_type' => 'bank',
            'payment_account_key' => $defaultInstrument?->slug ?? 'bank_default',
            'payment_instrument_id' => $defaultInstrument?->id,
        ]);

        return view('admin.finance.salary_distributions.create', [
            'employees' => $employees,
            'distribution' => $distribution,
            'paymentCategories' => $this->paymentInstruments->categoriesForDepositSelect(),
            'defaultPaymentInstrumentId' => $defaultInstrument?->id,
        ]);
    }

    public function contractAmounts(Request $request)
    {
        $employee = Employee::findOrFail($request->query('employee_id'));
        $start = Carbon::parse($request->query('period_start', now()->startOfMonth()->toDateString()))->startOfDay();
        $end = Carbon::parse($request->query('period_end', now()->endOfMonth()->toDateString()))->endOfDay();

        $contract = $employee->contracts()
            ->where('status', EmployeeContract::STATUS_ACTIVE)
            ->whereDate('start_date', '<=', $end)
            ->where(function ($query) use ($start) {
                $query->whereNull('end_date')->orWhereDate('end_date', '>=', $start);
            })
            ->orderByDesc('start_date')
            ->first();

        if (! $contract) {
            return response()->json([
                'found' => false,
                'message' => 'No active contract covers this period. Enter the amounts, or add a contract in HR first.',
            ]);
        }

        $extra = 0.0;
        $lines = [
            ['name' => 'Basic salary', 'amount' => round((float) $contract->salary_amount, 2)],
            ['name' => 'House allowance', 'amount' => round((float) $contract->house_allowance, 2)],
            ['name' => 'Medical allowance', 'amount' => round((float) $contract->medical_allowance, 2)],
        ];
        foreach ($contract->extra_splits ?? [] as $line) {
            $amount = round((float) ($line['amount'] ?? 0), 2);
            $extra += $amount;
            $lines[] = ['name' => $line['name'] ?? 'Salary line', 'amount' => $amount];
        }
        $lines[] = ['name' => 'Conveyance (TA)', 'amount' => round((float) $contract->travel_allowance, 2)];
        $lines[] = ['name' => 'Daily allowance (DA)', 'amount' => round((float) $contract->dearness_allowance, 2)];

        $base = round(
            (float) $contract->salary_amount
            + (float) $contract->house_allowance
            + (float) $contract->medical_allowance
            + $extra,
            2
        );

        $overtime = (float) EmployeeOvertime::query()
            ->where('employee_id', $employee->id)
            ->where('status', EmployeeOvertime::STATUS_APPROVED)
            ->whereBetween('work_date', [$start->toDateString(), $end->toDateString()])
            ->sum('amount');

        return response()->json([
            'found' => true,
            'reference' => $contract->reference,
            'base_salary' => $base,
            'ta_allowances' => round((float) $contract->travel_allowance, 2),
            'da_allowances' => round((float) $contract->dearness_allowance, 2),
            'bonus' => 0,
            'overtime_pay' => round($overtime, 2),
            'festival_yearly' => round((float) $contract->festival_bonus, 2),
            'lines' => $lines,
            'message' => 'Filled from contract '.$contract->reference.'. Base includes basic, house, and medical. Festival bonus stays yearly and is not added every month.',
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $distribution = null;

        DB::transaction(function () use ($data, &$distribution) {
            $distribution = $this->persistDistribution($data);
            $this->payrollPosting->sync($distribution);
        });

        if ($request->hasFile('document')) {
            $path = $request->file('document')->store('salary-distributions', 'public');
            $distribution->update(['document_path' => $path]);
        }

        return redirect()->route('admin.salary-distributions.index')->with('status', 'Salary distribution recorded.');
    }

    public function edit(SalaryDistribution $salaryDistribution)
    {
        $defaultInstrument = $this->paymentInstruments->defaultInstrument();

        return view('admin.finance.salary_distributions.edit', [
            'distribution' => $salaryDistribution,
            'employees' => Employee::orderBy('name')->get(),
            'paymentCategories' => $this->paymentInstruments->categoriesForDepositSelect(),
            'defaultPaymentInstrumentId' => $salaryDistribution->payment_instrument_id ?: $defaultInstrument?->id,
        ]);
    }

    public function update(Request $request, SalaryDistribution $salaryDistribution)
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($data, $salaryDistribution) {
            $distribution = $this->persistDistribution($data, $salaryDistribution);
            $this->payrollPosting->sync($distribution);
        });

        if ($request->hasFile('document')) {
            $path = $request->file('document')->store('salary-distributions', 'public');
            $salaryDistribution->update(['document_path' => $path]);
        }

        return redirect()->route('admin.salary-distributions.index')->with('status', 'Salary distribution updated.');
    }

    public function destroy(SalaryDistribution $salaryDistribution)
    {
        return redirect()
            ->route('admin.salary-distributions.index')
            ->withErrors([
                'salaryDistribution' => 'Posted salary distributions cannot be deleted. Preserve payroll history and correct them through controlled updates.',
            ]);
    }

    protected function validated(Request $request): array
    {
        $salaryDistribution = $request->route('salaryDistribution');

        $data = $request->validate([
            'employee_id' => [
                'required',
                'exists:employees,id',
                Rule::unique('salary_distributions')
                    ->ignore($salaryDistribution?->id)
                    ->where(function ($query) use ($request) {
                        return $query
                            ->where('period_start', $request->input('period_start'))
                            ->where('period_end', $request->input('period_end'));
                    }),
            ],
            'period_start' => 'required|date',
            'period_end' => 'required|date|after_or_equal:period_start',
            'base_salary' => 'required|numeric|min:0',
            'bonus' => 'nullable|numeric|min:0',
            'ta_allowances' => 'nullable|numeric|min:0',
            'da_allowances' => 'nullable|numeric|min:0',
            'commission' => 'nullable|numeric|min:0',
            'overtime_pay' => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|string|max:50',
            'payment_type' => 'required|in:bank,cash,payable',
            'payment_instrument_id' => [
                Rule::requiredIf(fn () => $request->input('payment_type') !== 'payable'),
                'nullable',
                Rule::exists('payment_instruments', 'id')->where(fn ($q) => $q->where('is_active', true)),
            ],
            'remarks' => 'nullable|string|max:255',
            'document' => 'nullable|file|max:10240',
        ]);

        if (($data['payment_type'] ?? null) === 'payable') {
            $data['payment_instrument_id'] = null;
            $data['payment_account_key'] = 'salary_payable';
        } else {
            [$instrumentId, $accountKey] = $this->paymentInstruments->resolveDeposit(
                isset($data['payment_instrument_id']) ? (int) $data['payment_instrument_id'] : null
            );
            $data['payment_instrument_id'] = $instrumentId;
            $data['payment_account_key'] = $accountKey;
            $data['payment_type'] = $this->paymentTypeFromInstrument($instrumentId, $data['payment_type']);
        }

        unset($data['document']);

        return $data;
    }

    protected function paymentTypeFromInstrument(?int $instrumentId, string $fallback): string
    {
        if (! $instrumentId) {
            return $fallback;
        }

        $instrument = \App\Models\PaymentInstrument::with('category')->find($instrumentId);

        return $instrument?->category?->postingPaymentType() ?? $fallback;
    }

    protected function persistDistribution(array $data, ?SalaryDistribution $salaryDistribution = null): SalaryDistribution
    {
        Employee::whereKey($data['employee_id'])->lockForUpdate()->first();

        $duplicateExists = SalaryDistribution::query()
            ->where('employee_id', $data['employee_id'])
            ->where('period_start', $data['period_start'])
            ->where('period_end', $data['period_end'])
            ->when($salaryDistribution, function ($query) use ($salaryDistribution) {
                $query->where($salaryDistribution->getKeyName(), '!=', $salaryDistribution->id);
            })
            ->lockForUpdate()
            ->exists();

        if ($duplicateExists) {
            throw ValidationException::withMessages([
                'employee_id' => 'A salary distribution already exists for this employee and period.',
            ]);
        }

        if ($salaryDistribution) {
            $salaryDistribution->update($data);

            return $salaryDistribution->fresh();
        }

        return SalaryDistribution::create($data);
    }
}
