<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\CustomerComplaint;
use App\Models\Employee;
use App\Models\Product;
use App\Models\SalesMasterOption;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerComplaintController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $complaints = CustomerComplaint::query()
            ->with(['agent', 'employee', 'product'])
            ->when(filled($status), fn ($query) => $query->where('status', $status))
            ->latest('opened_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.crm.complaints.index', [
            'complaints' => $complaints,
            'status' => $status,
            'openCount' => CustomerComplaint::query()->where('status', CustomerComplaint::OPEN)->count(),
            'progressCount' => CustomerComplaint::query()->where('status', CustomerComplaint::IN_PROGRESS)->count(),
            'resolvedCount' => CustomerComplaint::query()->where('status', CustomerComplaint::RESOLVED)->count(),
        ]);
    }

    public function create()
    {
        return view('admin.crm.complaints.create', [
            'agents' => Agent::query()->orderBy('name')->get(['id', 'name', 'district']),
            'employees' => Employee::query()->orderBy('name')->get(['id', 'name']),
            'products' => Product::query()->orderBy('name')->get(['id', 'name', 'sku']),
            'categories' => SalesMasterOption::names(SalesMasterOption::COMPLAINT_CATEGORY),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'agent_id' => 'nullable|exists:agents,id',
            'employee_id' => 'nullable|exists:employees,id',
            'product_id' => 'nullable|exists:products,id',
            'category' => ['required', Rule::in(SalesMasterOption::names(SalesMasterOption::COMPLAINT_CATEGORY))],
            'subject' => 'required|string|max:255',
            'details' => 'nullable|string',
            'opened_at' => 'required|date',
        ]);
        $data['status'] = CustomerComplaint::OPEN;

        CustomerComplaint::create($data);

        return redirect()->route('admin.complaints.index')->with('status', 'Complaint logged.');
    }

    public function update(Request $request, CustomerComplaint $complaint)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(CustomerComplaint::statuses()))],
        ]);
        $complaint->update($data);

        return back()->with('status', 'Complaint updated.');
    }
}
