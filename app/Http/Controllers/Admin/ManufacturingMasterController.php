<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ManufacturingMasterOption;
use App\Services\Manufacturing\BatchCodeGenerator;
use App\Models\ProductionRun;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ManufacturingMasterController extends Controller
{
    public function index()
    {
        $options = ManufacturingMasterOption::query()->orderBy('sort_order')->orderBy('name')->get();

        $pattern = ManufacturingMasterOption::batchPattern();

        return view('admin.manufacturing.master', [
            'lines' => $options->where('kind', ManufacturingMasterOption::LINE)->values(),
            'shifts' => $options->where('kind', ManufacturingMasterOption::SHIFT)->values(),
            'qcDecisions' => $options->where('kind', ManufacturingMasterOption::QC_DECISION)->values(),
            'qcResults' => ManufacturingMasterOption::QC_RESULTS,
            'batchPattern' => $pattern,
            'batchExample' => BatchCodeGenerator::example($pattern),
        ]);
    }

    public function store(Request $request)
    {
        $kind = (string) $request->input('kind');
        $data = $this->validated($request, $kind);

        ManufacturingMasterOption::query()->create([
            'kind' => $kind,
            'name' => $data['name'],
            'code' => $kind === ManufacturingMasterOption::QC_DECISION ? $data['code'] : null,
            'capacity' => $kind === ManufacturingMasterOption::LINE ? ($data['capacity'] ?? null) : null,
            'sort_order' => ((int) ManufacturingMasterOption::query()->where('kind', $kind)->max('sort_order')) + 10,
        ]);

        return redirect()
            ->route('admin.manufacturing-master.index')
            ->with('status', match ($kind) {
                ManufacturingMasterOption::LINE => 'Production line added.',
                ManufacturingMasterOption::QC_DECISION => 'QC decision added.',
                default => 'Shift added.',
            });
    }

    public function update(Request $request, ManufacturingMasterOption $option)
    {
        $request->merge(['kind' => $option->kind]);
        $data = $this->validated($request, $option->kind, $option->id);
        $previous = $option->name;

        $option->name = $data['name'];
        if ($option->kind === ManufacturingMasterOption::LINE) {
            $option->capacity = $data['capacity'] ?? null;
        }
        if ($option->kind === ManufacturingMasterOption::QC_DECISION) {
            $option->code = $data['code'];
        }
        $option->save();

        if ($previous !== $option->name && $option->kind === ManufacturingMasterOption::LINE) {
            ProductionRun::query()->where('line', $previous)->update(['line' => $option->name]);
        }
        if ($previous !== $option->name && $option->kind === ManufacturingMasterOption::SHIFT) {
            ProductionRun::query()->where('shift', $previous)->update(['shift' => $option->name]);
        }

        return redirect()
            ->route('admin.manufacturing-master.index')
            ->with('status', 'Saved.');
    }

    public function updateBatchPattern(Request $request)
    {
        $pattern = BatchCodeGenerator::assertValid((string) $request->input('pattern'));

        ManufacturingMasterOption::query()->updateOrCreate(
            ['kind' => ManufacturingMasterOption::BATCH_CODE],
            ['name' => $pattern, 'capacity' => null, 'sort_order' => 0]
        );

        return redirect()
            ->route('admin.manufacturing-master.index')
            ->with('status', 'Batch code pattern saved. New lots will use it.');
    }

    public function destroy(ManufacturingMasterOption $option)
    {
        if ($option->kind === ManufacturingMasterOption::BATCH_CODE) {
            return redirect()
                ->route('admin.manufacturing-master.index')
                ->with('error', 'The batch code pattern stays in place. Change it instead of deleting it.');
        }

        if ($option->isLastQcResult()) {
            return redirect()
                ->route('admin.manufacturing-master.index')
                ->with('error', 'Keep at least one decision for each result: approve all, partial, and reject all.');
        }

        if ($option->usageCount() > 0) {
            return redirect()
                ->route('admin.manufacturing-master.index')
                ->with('error', 'This is used on production runs, so it cannot be deleted.');
        }

        $option->delete();

        return redirect()
            ->route('admin.manufacturing-master.index')
            ->with('status', 'Removed.');
    }

    private function validated(Request $request, ?string $kind, ?int $ignoreId = null): array
    {
        $rules = [
            'kind' => ['required', Rule::in([
                ManufacturingMasterOption::LINE,
                ManufacturingMasterOption::SHIFT,
                ManufacturingMasterOption::QC_DECISION,
            ])],
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('manufacturing_master_options', 'name')->where('kind', $kind)->ignore($ignoreId),
            ],
        ];

        if ($kind === ManufacturingMasterOption::LINE) {
            $rules['capacity'] = ['nullable', 'integer', 'min:0', 'max:10000000'];
        }

        if ($kind === ManufacturingMasterOption::QC_DECISION) {
            $rules['code'] = ['required', Rule::in(array_keys(ManufacturingMasterOption::QC_RESULTS))];
        }

        $data = $request->validate($rules);
        $data['name'] = trim($data['name']);
        if ($kind === ManufacturingMasterOption::LINE && ($data['capacity'] ?? '') === '') {
            $data['capacity'] = null;
        }

        return $data;
    }
};
