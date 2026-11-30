<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\ExpenseCategory;
use App\Services\Accounting\PaymentInstrumentService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExpenseCategoryController extends Controller
{
    public function __construct(protected PaymentInstrumentService $paymentInstruments)
    {
    }

    public function index()
    {
        $categories = ExpenseCategory::with(['account', 'payableAccount', 'defaultPaymentInstrument.account'])
            ->ordered()
            ->get();

        $expenseAccounts = Account::postable()
            ->where('type', 'expense')
            ->orderBy('code')
            ->get();

        $payableAccounts = Account::postable()
            ->where('type', 'liability')
            ->orderBy('code')
            ->get();

        $defaultInstrument = $this->paymentInstruments->defaultInstrument();

        return view('admin.finance.expense_categories.index', [
            'categories' => $categories,
            'expenseAccounts' => $expenseAccounts,
            'payableAccounts' => $payableAccounts,
            'paymentCategories' => $this->paymentInstruments->categoriesForDepositSelect(),
            'defaultPaymentInstrumentId' => $defaultInstrument?->id,
        ]);
    }

    public function update(Request $request, ExpenseCategory $expenseCategory)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'account_id' => [
                'required',
                Rule::exists('accounts', 'id')->where(fn ($q) => $q->where('is_group', false)->where('type', 'expense')),
            ],
            'payable_account_id' => [
                'nullable',
                Rule::exists('accounts', 'id')->where(fn ($q) => $q->where('is_group', false)->where('type', 'liability')),
            ],
            'default_payment_type' => 'required|in:bank,cash,payable',
            'default_payment_instrument_id' => [
                Rule::requiredIf(fn () => $request->input('default_payment_type') !== ExpenseCategory::PAYMENT_PAYABLE),
                'nullable',
                Rule::exists('payment_instruments', 'id')->where(fn ($q) => $q->where('is_active', true)),
            ],
            'is_active' => 'sometimes|boolean',
        ]);

        if (($data['default_payment_type'] ?? null) === ExpenseCategory::PAYMENT_PAYABLE) {
            $data['default_payment_instrument_id'] = null;
            $data['default_payment_account_key'] = $expenseCategory->default_payment_account_key ?: 'bank_default';
        } else {
            [$instrumentId, $accountKey] = $this->paymentInstruments->resolveDeposit(
                isset($data['default_payment_instrument_id']) ? (int) $data['default_payment_instrument_id'] : null
            );
            $data['default_payment_instrument_id'] = $instrumentId;
            $data['default_payment_account_key'] = $accountKey;
        }

        $expenseCategory->update([
            ...$data,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('admin.expense-categories.index')
            ->with('status', 'Expense category mapping updated.');
    }
}
