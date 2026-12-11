<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContractTemplate;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContractTemplateController extends Controller
{
    public function index()
    {
        $templates = ContractTemplate::query()->orderByDesc('is_default')->orderBy('name')->get();

        return view('admin.hr.contract-templates.index', compact('templates'));
    }

    public function create()
    {
        return view('admin.hr.contract-templates.form', [
            'template' => new ContractTemplate([
                'body_en' => ContractTemplate::defaultEnglish(),
                'body_bn' => ContractTemplate::defaultBengali(),
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $template = ContractTemplate::create($data);
        $this->keepOneDefault($template, $request->boolean('is_default') || ContractTemplate::query()->count() === 1);

        return redirect()->route('admin.contract-templates.index')->with('status', $template->name.' saved.');
    }

    public function edit(ContractTemplate $contractTemplate)
    {
        return view('admin.hr.contract-templates.form', [
            'template' => $contractTemplate,
        ]);
    }

    public function update(Request $request, ContractTemplate $contractTemplate)
    {
        $contractTemplate->update($this->validated($request, $contractTemplate->id));
        $this->keepOneDefault($contractTemplate, $request->boolean('is_default'));

        return redirect()->route('admin.contract-templates.index')->with('status', $contractTemplate->name.' updated. Contracts that use it will print the new wording.');
    }

    public function destroy(ContractTemplate $contractTemplate)
    {
        if ($contractTemplate->usageCount() > 0) {
            return back()->with('error', $contractTemplate->name.' is used by a contract and cannot be deleted.');
        }

        if (ContractTemplate::query()->count() === 1) {
            return back()->with('error', 'Keep at least one contract template.');
        }

        $wasDefault = $contractTemplate->is_default;
        $contractTemplate->delete();

        if ($wasDefault) {
            $next = ContractTemplate::query()->orderBy('name')->first();
            if ($next) {
                $next->update(['is_default' => true]);
            }
        }

        return redirect()->route('admin.contract-templates.index')->with('status', 'Template removed.');
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('contract_templates', 'name')->ignore($ignoreId),
            ],
            'body_en' => 'required|string',
            'body_bn' => 'required|string',
        ]);
    }

    private function keepOneDefault(ContractTemplate $template, bool $makeDefault): void
    {
        $anotherDefault = ContractTemplate::query()
            ->where('is_default', true)
            ->where('id', '!=', $template->id)
            ->exists();

        if ($makeDefault || ! $anotherDefault) {
            ContractTemplate::query()->where('id', '!=', $template->id)->update(['is_default' => false]);
            $template->update(['is_default' => true]);
        }
    }
}
