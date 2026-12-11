<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeLeave;
use App\Models\HrOrgOption;
use App\Models\PayrollComponent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class HrMasterController extends Controller
{
    public function index()
    {
        $departments = HrOrgOption::query()->kind(HrOrgOption::DEPARTMENT)->get();
        $positions = HrOrgOption::query()->kind(HrOrgOption::POSITION)->get();
        $workZones = HrOrgOption::query()->kind(HrOrgOption::WORK_ZONE)->get();
        $schedules = HrOrgOption::query()->kind(HrOrgOption::WORKING_SCHEDULE)->get();
        $leaveTypes = HrOrgOption::query()->kind(HrOrgOption::LEAVE_TYPE)->get();
        $leaveCounts = EmployeeLeave::query()
            ->select('type', DB::raw('COUNT(*) as total'))
            ->groupBy('type')
            ->pluck('total', 'type');
        $headcounts = [
            'department' => $this->headcount('department'),
            'position' => $this->headcount('job_position'),
            'work_zone' => $this->headcount('work_zone'),
        ];
        $splits = PayrollComponent::query()->where('group', PayrollComponent::GROUP_SPLIT)->orderBy('sort_order')->get();
        $bonuses = PayrollComponent::query()->where('group', PayrollComponent::GROUP_BONUS)->orderBy('sort_order')->get();
        $splitTotal = round((float) $splits->where('is_active', true)->sum('percent'), 2);

        return view('admin.hr.master', compact(
            'departments',
            'positions',
            'workZones',
            'schedules',
            'leaveTypes',
            'leaveCounts',
            'headcounts',
            'splits',
            'bonuses',
            'splitTotal',
        ));
    }

    public function storeOption(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'kind' => ['required', Rule::in([
                HrOrgOption::DEPARTMENT,
                HrOrgOption::POSITION,
                HrOrgOption::WORK_ZONE,
                HrOrgOption::WORKING_SCHEDULE,
                HrOrgOption::LEAVE_TYPE,
            ])],
            'name' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return $this->reopenModal($validator, 'add-option', route('admin.hr-master.options.store'), 'Add '.$this->kindLabel($request->input('kind')));
        }

        $data = $validator->validated();
        $name = trim($data['name']);
        $exists = HrOrgOption::query()
            ->where('kind', $data['kind'])
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->exists();

        if ($exists) {
            return $this->reopenModal(
                $validator,
                'add-option',
                route('admin.hr-master.options.store'),
                'Add '.$this->kindLabel($data['kind']),
                ['name' => 'That name is already in the list.']
            );
        }

        HrOrgOption::create([
            'kind' => $data['kind'],
            'name' => $name,
            'sort_order' => ((int) HrOrgOption::query()->where('kind', $data['kind'])->max('sort_order')) + 10,
        ]);

        return back()->with('status', 'Added '.$name.'.');
    }

    public function updateOption(Request $request, HrOrgOption $option)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
        ]);
        $heading = 'Edit '.$this->kindLabel($option->kind);
        $action = route('admin.hr-master.options.update', $option);

        if ($validator->fails()) {
            return $this->reopenModal($validator, 'edit-option', $action, $heading);
        }

        $name = trim($validator->validated()['name']);
        $exists = HrOrgOption::query()
            ->where('kind', $option->kind)
            ->where('id', '!=', $option->id)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->exists();

        if ($exists) {
            return $this->reopenModal($validator, 'edit-option', $action, $heading, ['name' => 'That name is already in the list.']);
        }

        $previous = $option->name;
        $option->update(['name' => $name]);

        if ($option->kind === HrOrgOption::LEAVE_TYPE && $previous !== $name) {
            EmployeeLeave::query()->where('type', $previous)->update(['type' => $name]);
            if (Schema::hasTable('employee_leave_balances')) {
                DB::table('employee_leave_balances')->where('type', $previous)->update(['type' => $name]);
            }
        }

        return back()->with('status', 'Updated '.$name.'.');
    }

    public function destroyOption(HrOrgOption $option)
    {
        $name = $option->name;
        $option->delete();

        return back()->with('status', 'Removed '.$name.'. Existing employees keep the old value until you change them.');
    }

    public function updateComponent(Request $request, PayrollComponent $component)
    {
        $isBonus = $component->group === PayrollComponent::GROUP_BONUS;
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'percent' => 'required|numeric|min:0|max:1000',
            'times_per_year' => $isBonus ? 'required|integer|min:1|max:12' : 'nullable|integer|min:1|max:12',
        ]);
        $mode = $isBonus ? 'edit-bonus' : 'edit-split';
        $heading = $isBonus ? 'Edit bonus' : 'Edit salary line';
        $action = route('admin.hr-master.components.update', $component);

        if ($validator->fails()) {
            return $this->reopenModal($validator, $mode, $action, $heading);
        }

        $data = $validator->validated();
        $component->name = trim($data['name']);
        $component->percent = $data['percent'];
        if ($isBonus) {
            $component->times_per_year = (int) $data['times_per_year'];
        }
        $component->save();

        return back()->with('status', $component->name.' updated.');
    }

    public function storeBonus(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'percent' => 'required|numeric|min:0|max:1000',
            'times_per_year' => 'required|integer|min:1|max:12',
        ]);

        if ($validator->fails()) {
            return $this->reopenModal($validator, 'add-bonus', route('admin.hr-master.bonuses.store'), 'Add bonus');
        }

        $data = $validator->validated();

        $base = Str::slug($data['name'], '_');
        $code = $base !== '' ? $base : 'bonus';
        $suffix = 1;
        while (PayrollComponent::query()->where('code', $code)->exists()) {
            $code = $base.'_'.$suffix;
            $suffix++;
        }

        PayrollComponent::create([
            'code' => $code,
            'name' => trim($data['name']),
            'group' => PayrollComponent::GROUP_BONUS,
            'basis' => 'basic',
            'percent' => $data['percent'],
            'times_per_year' => $data['times_per_year'],
            'is_locked' => false,
            'is_active' => true,
            'sort_order' => ((int) PayrollComponent::query()->max('sort_order')) + 10,
        ]);

        return back()->with('status', 'Bonus category added.');
    }

    public function storeSplit(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'percent' => 'required|numeric|min:0|max:1000',
        ]);

        if ($validator->fails()) {
            return $this->reopenModal($validator, 'add-split', route('admin.hr-master.splits.store'), 'Add salary line');
        }

        $data = $validator->validated();
        $base = Str::slug($data['name'], '_');
        $code = $base !== '' ? $base : 'split';
        $suffix = 1;
        while (PayrollComponent::query()->where('code', $code)->exists()) {
            $code = $base.'_'.$suffix;
            $suffix++;
        }

        PayrollComponent::create([
            'code' => $code,
            'name' => trim($data['name']),
            'group' => PayrollComponent::GROUP_SPLIT,
            'basis' => 'gross',
            'percent' => $data['percent'],
            'times_per_year' => null,
            'is_locked' => false,
            'is_active' => true,
            'sort_order' => ((int) PayrollComponent::query()->max('sort_order')) + 10,
        ]);

        return back()->with('status', 'Salary line added.');
    }

    public function destroyComponent(PayrollComponent $component)
    {
        if ($component->is_locked && $component->group !== PayrollComponent::GROUP_SPLIT) {
            return back()->withErrors(['component' => 'This salary line is part of the standard structure. Change the percent instead of deleting it.']);
        }

        $component->delete();

        $message = $component->group === PayrollComponent::GROUP_SPLIT
            ? 'Salary line removed.'
            : 'Bonus category removed.';

        return back()->with('status', $message);
    }

    private function kindLabel(?string $kind): string
    {
        return match ($kind) {
            HrOrgOption::POSITION => 'position',
            HrOrgOption::WORK_ZONE => 'work zone',
            HrOrgOption::WORKING_SCHEDULE => 'working schedule',
            HrOrgOption::LEAVE_TYPE => 'leave type',
            default => 'department',
        };
    }

    private function headcount(string $column)
    {
        return Employee::query()
            ->select($column, DB::raw('COUNT(*) as total'))
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->groupBy($column)
            ->pluck('total', $column);
    }

    private function reopenModal($validator, string $modal, string $action, string $heading, array $extra = [])
    {
        $errors = $validator->errors();
        foreach ($extra as $key => $message) {
            $errors->add($key, $message);
        }

        return back()
            ->withErrors($errors)
            ->withInput()
            ->with('hr_modal', $modal)
            ->with('hr_action', $action)
            ->with('hr_heading', $heading);
    }
}
