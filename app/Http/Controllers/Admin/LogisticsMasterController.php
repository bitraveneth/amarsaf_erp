<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryRoute;
use App\Models\LogisticsMasterOption;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LogisticsMasterController extends Controller
{
    public function index()
    {
        $options = LogisticsMasterOption::query()
            ->with('parent')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.logistics.master', [
            'districts' => $options->where('kind', LogisticsMasterOption::DISTRICT)->values(),
            'areas' => $options->where('kind', LogisticsMasterOption::AREA)->values(),
            'statuses' => $options->where('kind', LogisticsMasterOption::STATUS)->values(),
            'behaviors' => LogisticsMasterOption::behaviors(),
        ]);
    }

    public function store(Request $request)
    {
        $kind = (string) $request->input('kind');
        $data = $this->validated($request, $kind);

        LogisticsMasterOption::create([
            'kind' => $kind,
            'code' => $kind === LogisticsMasterOption::STATUS
                ? $this->statusCode($data['name'])
                : $this->placeCode($kind, $data['name']),
            'name' => $data['name'],
            'parent_id' => $kind === LogisticsMasterOption::AREA ? $data['parent_id'] : null,
            'behavior' => $kind === LogisticsMasterOption::STATUS ? $data['behavior'] : null,
            'is_locked' => false,
            'sort_order' => ((int) LogisticsMasterOption::query()->where('kind', $kind)->max('sort_order')) + 10,
        ]);

        return redirect()->route('admin.logistics-master.index')->with('status', $data['name'].' added.');
    }

    public function update(Request $request, LogisticsMasterOption $option)
    {
        if ($option->kind === LogisticsMasterOption::STATUS && $option->is_locked && ! $request->filled('behavior')) {
            $request->merge(['behavior' => $option->behavior]);
        }

        $data = $this->validated($request, $option->kind, $option->id);
        $previousName = $option->name;
        $previousParent = $option->parent?->name;

        $option->name = $data['name'];
        if ($option->kind === LogisticsMasterOption::AREA) {
            $option->parent_id = $data['parent_id'];
        }
        if ($option->kind === LogisticsMasterOption::STATUS && ! $option->is_locked) {
            $option->behavior = $data['behavior'];
        }
        $option->save();
        $option->load('parent');

        $this->renameUsage($option, $previousName, $previousParent);

        return redirect()->route('admin.logistics-master.index')->with('status', $option->name.' updated.');
    }

    public function destroy(LogisticsMasterOption $option)
    {
        if ($option->is_locked) {
            return back()->with('error', $option->name.' is part of the delivery flow and cannot be deleted.');
        }

        $used = $option->usageCount();
        if ($used > 0) {
            return back()->with('error', $option->name.' is already in use and cannot be deleted.');
        }

        $option->delete();

        return redirect()->route('admin.logistics-master.index')->with('status', $option->name.' removed.');
    }

    private function validated(Request $request, ?string $kind, ?int $ignoreId = null): array
    {
        $rules = [
            'kind' => ['required', Rule::in([
                LogisticsMasterOption::DISTRICT,
                LogisticsMasterOption::AREA,
                LogisticsMasterOption::STATUS,
            ])],
            'name' => ['required', 'string', 'max:255'],
        ];

        if ($kind === LogisticsMasterOption::AREA) {
            $rules['parent_id'] = ['required', Rule::exists('logistics_master_options', 'id')->where('kind', LogisticsMasterOption::DISTRICT)];
            $rules['name'][] = Rule::unique('logistics_master_options', 'name')
                ->where('kind', LogisticsMasterOption::AREA)
                ->where('parent_id', $request->input('parent_id'))
                ->ignore($ignoreId);
        } elseif ($kind === LogisticsMasterOption::STATUS) {
            $rules['name'][] = Rule::unique('logistics_master_options', 'name')
                ->where('kind', LogisticsMasterOption::STATUS)
                ->ignore($ignoreId);
            $rules['behavior'] = ['required', Rule::in(array_keys(LogisticsMasterOption::behaviors()))];
        } else {
            $rules['name'][] = Rule::unique('logistics_master_options', 'name')
                ->where('kind', LogisticsMasterOption::DISTRICT)
                ->ignore($ignoreId);
        }

        return $request->validate($rules);
    }

    private function statusCode(string $name): string
    {
        $base = Str::slug($name, '_');
        if ($base === '') {
            $base = 'status';
        }

        $code = $base;
        $suffix = 2;
        while (LogisticsMasterOption::query()->where('kind', LogisticsMasterOption::STATUS)->where('code', $code)->exists()) {
            $code = $base.'_'.$suffix;
            $suffix++;
        }

        return $code;
    }

    private function placeCode(string $kind, string $name): string
    {
        $base = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name) ?? '', 0, 4));
        if ($base === '') {
            $base = 'X';
        }

        $code = $base;
        $suffix = 2;
        while (LogisticsMasterOption::query()->where('kind', $kind)->where('code', $code)->exists()) {
            $code = $base.$suffix;
            $suffix++;
        }

        return $code;
    }

    private function renameUsage(LogisticsMasterOption $option, string $previousName, ?string $previousParent): void
    {
        if ($option->kind === LogisticsMasterOption::DISTRICT && $previousName !== $option->name) {
            DeliveryRoute::query()->where('zone', $previousName)->update(['zone' => $option->name]);
        }

        if ($option->kind === LogisticsMasterOption::AREA) {
            DeliveryRoute::query()
                ->where('area', $previousName)
                ->when($previousParent, fn ($query) => $query->where('zone', $previousParent))
                ->update([
                    'area' => $option->name,
                    'zone' => $option->parent?->name,
                ]);
        }
    }
}
