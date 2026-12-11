<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\AgentMasterOption;
use App\Models\KycDocumentType;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AgentMasterController extends Controller
{
    public function index()
    {
        $options = AgentMasterOption::query()->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.agents.master', [
            'categories' => $options->where('kind', AgentMasterOption::CATEGORY)->values(),
            'zones' => $options->where('kind', AgentMasterOption::ZONE)->values(),
            'areas' => $options->where('kind', AgentMasterOption::AREA)->values(),
            'documentTypes' => KycDocumentType::ordered()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $kind = $request->input('kind');
        $data = $this->validated($request, $kind);

        AgentMasterOption::create([
            'kind' => $kind,
            'code' => $kind === AgentMasterOption::CATEGORY
                ? $this->categoryCode($data['name'])
                : AgentMasterOption::uniqueCode($kind, $data['name']),
            'name' => $data['name'],
            'can_have_children' => $kind === AgentMasterOption::CATEGORY && $request->boolean('can_have_children'),
            'earns_commission' => $kind !== AgentMasterOption::CATEGORY || $request->boolean('earns_commission'),
            'allows_credit' => $kind !== AgentMasterOption::CATEGORY || $request->boolean('allows_credit'),
            'sort_order' => ((int) AgentMasterOption::query()->where('kind', $kind)->max('sort_order')) + 10,
        ]);

        return redirect()->route('admin.agent-master.index')->with('status', $data['name'].' added.');
    }

    public function update(Request $request, AgentMasterOption $option)
    {
        $data = $this->validated($request, $option->kind, $option->id);
        $previous = $option->name;

        $option->name = $data['name'];
        if ($option->kind === AgentMasterOption::CATEGORY) {
            $option->can_have_children = $request->boolean('can_have_children');
            $option->earns_commission = $request->boolean('earns_commission');
            $option->allows_credit = $request->boolean('allows_credit');
        }
        $option->save();

        if ($previous !== $option->name) {
            $this->renameUsage($option, $previous);
        }

        return redirect()->route('admin.agent-master.index')->with('status', $option->name.' updated.');
    }

    public function destroy(AgentMasterOption $option)
    {
        $used = $option->usageCount();
        if ($used > 0) {
            return back()->with('error', $option->name.' is used by '.$used.' agent'.($used === 1 ? '' : 's').' and cannot be deleted.');
        }

        $option->delete();

        return redirect()->route('admin.agent-master.index')->with('status', $option->name.' removed.');
    }

    private function validated(Request $request, ?string $kind, ?int $ignoreId = null): array
    {
        return $request->validate([
            'kind' => ['required', Rule::in([
                AgentMasterOption::CATEGORY,
                AgentMasterOption::ZONE,
                AgentMasterOption::AREA,
            ])],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('agent_master_options', 'name')->where('kind', $kind)->ignore($ignoreId),
            ],
        ]);
    }

    private function categoryCode(string $name): string
    {
        $base = Str::slug($name, '_');
        if ($base === '') {
            $base = 'category';
        }

        $code = $base;
        $suffix = 2;
        while (AgentMasterOption::query()->where('kind', AgentMasterOption::CATEGORY)->where('code', $code)->exists()) {
            $code = $base.'_'.$suffix;
            $suffix++;
        }

        return $code;
    }

    private function renameUsage(AgentMasterOption $option, string $previous): void
    {
        if ($option->kind === AgentMasterOption::ZONE) {
            Agent::query()->where('zone', $previous)->update(['zone' => $option->name]);
        }

        if ($option->kind === AgentMasterOption::AREA) {
            Agent::query()->where('area', $previous)->update(['area' => $option->name]);
        }
    }
}
