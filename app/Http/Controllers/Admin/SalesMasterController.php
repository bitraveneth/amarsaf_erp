<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Client;
use App\Models\CustomerComplaint;
use App\Models\SalesMasterOption;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SalesMasterController extends Controller
{
    public function index()
    {
        $options = SalesMasterOption::query()->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.crm.master', [
            'districts' => $options->where('kind', SalesMasterOption::DISTRICT)->values(),
            'categories' => $options->where('kind', SalesMasterOption::COMPLAINT_CATEGORY)->values(),
            'payments' => $options->where('kind', SalesMasterOption::PAYMENT_METHOD)->values(),
            'orderTypes' => $options->where('kind', SalesMasterOption::ORDER_TYPE)->values(),
        ]);
    }

    public function store(Request $request)
    {
        $kind = $request->input('kind');
        $data = $this->validated($request, $kind);

        SalesMasterOption::create([
            'kind' => $kind,
            'code' => $this->needsCode($kind) ? $this->uniqueCode($kind, $data['name']) : null,
            'name' => $data['name'],
            'is_credit' => $kind === SalesMasterOption::PAYMENT_METHOD && $request->boolean('is_credit'),
            'reserves_stock' => $kind !== SalesMasterOption::ORDER_TYPE || $request->boolean('reserves_stock'),
            'billable' => $kind !== SalesMasterOption::ORDER_TYPE || $request->boolean('billable'),
            'earns_commission' => $kind === SalesMasterOption::ORDER_TYPE && $request->boolean('earns_commission'),
            'counts_as_return' => $kind === SalesMasterOption::ORDER_TYPE && $request->boolean('counts_as_return'),
            'is_locked' => false,
            'sort_order' => ((int) SalesMasterOption::query()->where('kind', $kind)->max('sort_order')) + 10,
        ]);

        return redirect()->route('admin.crm-master.index')->with('status', $data['name'].' added.');
    }

    public function update(Request $request, SalesMasterOption $option)
    {
        $data = $this->validated($request, $option->kind, $option->id);
        $previous = $option->name;

        $option->name = $data['name'];
        if ($option->kind === SalesMasterOption::PAYMENT_METHOD) {
            $option->is_credit = $option->code === 'credit' || $request->boolean('is_credit');
        }
        if ($option->kind === SalesMasterOption::ORDER_TYPE) {
            $option->reserves_stock = $request->boolean('reserves_stock');
            $option->billable = $request->boolean('billable');
            $option->earns_commission = $request->boolean('earns_commission');
            $option->counts_as_return = $option->code === 'return' || $request->boolean('counts_as_return');
        }
        $option->save();

        if ($previous !== $option->name) {
            $this->renameUsage($option, $previous);
        }

        return redirect()->route('admin.crm-master.index')->with('status', $option->name.' updated.');
    }

    public function destroy(SalesMasterOption $option)
    {
        if ($option->code === 'return' || $option->code === 'credit') {
            return back()->with('error', $option->name.' cannot be deleted.');
        }

        $used = $option->usageCount();
        if ($used > 0) {
            return back()->with('error', $option->name.' is used on '.$used.' record'.($used === 1 ? '' : 's').' and cannot be deleted.');
        }

        $option->delete();

        return redirect()->route('admin.crm-master.index')->with('status', $option->name.' removed.');
    }

    private function validated(Request $request, ?string $kind, ?int $ignoreId = null): array
    {
        return $request->validate([
            'kind' => ['required', Rule::in([
                SalesMasterOption::DISTRICT,
                SalesMasterOption::COMPLAINT_CATEGORY,
                SalesMasterOption::PAYMENT_METHOD,
                SalesMasterOption::ORDER_TYPE,
            ])],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('sales_master_options', 'name')->where('kind', $kind)->ignore($ignoreId),
            ],
        ]);
    }

    private function needsCode(string $kind): bool
    {
        return in_array($kind, [SalesMasterOption::PAYMENT_METHOD, SalesMasterOption::ORDER_TYPE], true);
    }

    private function uniqueCode(string $kind, string $name): string
    {
        $base = Str::slug($name, '_');
        if ($base === '') {
            $base = 'custom';
        }
        $code = $base;
        $suffix = 2;
        while (SalesMasterOption::query()->where('kind', $kind)->where('code', $code)->exists()) {
            $code = $base.'_'.$suffix;
            $suffix++;
        }

        return $code;
    }

    private function renameUsage(SalesMasterOption $option, string $previous): void
    {
        if ($option->kind === SalesMasterOption::DISTRICT) {
            Agent::query()->where('district', $previous)->update(['district' => $option->name]);
            Client::query()->where('district', $previous)->update(['district' => $option->name]);
        }
        if ($option->kind === SalesMasterOption::COMPLAINT_CATEGORY) {
            CustomerComplaint::query()->where('category', $previous)->update(['category' => $option->name]);
        }
    }
};
