<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\SalesMasterOption;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('q');
        $clients = Client::query()
            ->withCount('orders')
            ->when(filled($search), function ($query) use ($search) {
                $term = '%'.$search.'%';
                $query->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', $term)
                        ->orWhere('contact_name', 'like', $term)
                        ->orWhere('phone', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('district', 'like', $term)
                        ->orWhere('division', 'like', $term);
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.clients.index', compact('clients', 'search'));
    }

    public function create(Request $request)
    {
        return view('admin.clients.create', [
            'client' => new Client(['client_type' => Client::TYPE_PERSON]),
            'next' => $request->query('next'),
        ]);
    }

    public function store(Request $request)
    {
        $client = Client::create($this->validated($request) + ['is_active' => true]);

        if ($request->input('next') === 'order') {
            return redirect()
                ->route('admin.orders.create', ['buyer' => 'client', 'client_id' => $client->id])
                ->with('status', 'Client saved. Continue the order.');
        }

        return redirect()->route('admin.clients.show', $client)->with('status', 'Client saved.');
    }

    public function show(Client $client)
    {
        $orders = $client->orders()
            ->with(['invoice.receipts', 'invoice.creditNotes', 'invoice.advanceApplications', 'deliveries'])
            ->latest()
            ->paginate(10);

        $invoices = Invoice::query()
            ->with(['receipts', 'creditNotes', 'advanceApplications'])
            ->whereHas('order', fn ($query) => $query->where('client_id', $client->id))
            ->get();

        $amountDue = round((float) $invoices->sum(fn (Invoice $invoice) => (float) $invoice->outstanding), 2);
        $dueInvoices = $invoices->filter(fn (Invoice $invoice) => (float) $invoice->outstanding > 0.01)->count();
        $openOrders = $client->orders()
            ->whereNotIn('order_type', SalesMasterOption::returnCodes())
            ->whereNotIn('status', ['delivered', 'cancelled'])
            ->count();

        return view('admin.clients.show', [
            'client' => $client,
            'orders' => $orders,
            'orderCount' => $client->orders()->count(),
            'openOrders' => $openOrders,
            'amountDue' => $amountDue,
            'dueInvoices' => $dueInvoices,
            'currencyCode' => config('app.currency', 'BDT'),
        ]);
    }

    public function edit(Client $client)
    {
        return view('admin.clients.edit', compact('client'));
    }

    public function update(Request $request, Client $client)
    {
        $client->update($this->validated($request));

        return redirect()->route('admin.clients.show', $client)->with('status', 'Client updated.');
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'client_type' => ['required', Rule::in([Client::TYPE_PERSON, Client::TYPE_COMPANY])],
            'name' => 'required|string|max:255',
            'contact_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'division' => ['nullable', Rule::in(Client::DIVISIONS)],
            'district' => ['nullable', 'string', 'max:255', Rule::in(SalesMasterOption::names(SalesMasterOption::DISTRICT))],
            'postal_code' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        foreach (['contact_name', 'phone', 'email', 'division', 'district', 'postal_code', 'address', 'notes'] as $field) {
            $data[$field] = filled($data[$field] ?? null) ? trim($data[$field]) : null;
        }

        return $data;
    }
}
