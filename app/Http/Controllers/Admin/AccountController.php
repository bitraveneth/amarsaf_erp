<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ResolvesDashboardPeriod;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\JournalEntryLine;
use App\Models\LedgerEntry;
use App\Exceptions\AccountingPeriodClosedException;
use App\Services\Accounting\AccountOpeningBalanceService;
use App\Services\Accounting\AccountPathService;
use App\Services\Accounting\AccountResolver;
use App\Services\Accounting\ChartOfAccountsExportService;
use App\Services\Accounting\ChartOfAccountsSummaryService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class AccountController extends Controller
{
    use ResolvesDashboardPeriod;

    public function index(Request $request, ChartOfAccountsExportService $coaExport, ChartOfAccountsSummaryService $coaSummary)
    {
        [$from, $to, $range] = $this->resolveDashboardPeriod($request);
        $periodLabel = $this->dashboardPeriodLabel($from, $to, $range);
        $rangeOptions = $this->dashboardRangeOptions();
        $currencyCode = config('app.currency', 'BDT');

        $selectedRoot = $request->query('root');
        $validRoots = Account::REPORT_ROOTS;

        if (! in_array($selectedRoot, $validRoots, true)) {
            $selectedRoot = null;
        }

        $selectedType = $coaExport->normalizeType($request->query('type'));
        $viewMode = in_array($request->query('view'), ['structure', 'balance'], true)
            ? $request->query('view')
            : 'balance';

        $allAccounts = Account::query()->orderBy('code')->get();
        $accountMap = $allAccounts->keyBy('id');
        $groupAccounts = Account::query()->groups()->orderBy('code')->get();

        $roots = Account::query()
            ->roots()
            ->when($selectedRoot, fn ($q) => $q->where('report_root', $selectedRoot))
            ->with(['children.children.children.children'])
            ->orderBy('code')
            ->get();

        $roots = $coaExport->pruneTreeByType($roots, $selectedType);

        $stats = [
            'total' => $allAccounts->count(),
            'groups' => $allAccounts->where('is_group', true)->count(),
            'ledgers' => $allAccounts->where('is_group', false)->count(),
            'active' => $allAccounts->where('is_active', true)->count(),
            'inactive' => $allAccounts->where('is_active', false)->count(),
        ];

        $structureTypeCards = collect(['asset', 'liability', 'equity', 'income', 'expense'])->mapWithKeys(function (string $type) use ($allAccounts) {
            $subset = $allAccounts->where('type', $type);

            return [$type => [
                'count' => $subset->count(),
                'groups' => $subset->where('is_group', true)->count(),
                'ledgers' => $subset->where('is_group', false)->count(),
            ]];
        });

        $balancePeriod = [];
        $balanceClosing = [];
        $netAssets = 0.0;
        $typeCards = $structureTypeCards;

        if ($viewMode === 'balance') {
            $summary = $coaSummary->summarize($from, $to, $allAccounts);
            $typeCards = collect($summary['type_cards']);
            $balancePeriod = $summary['period'];
            $balanceClosing = $summary['closing'];
            $netAssets = $summary['net_assets'];
        }

        $groupIds = $allAccounts->where('is_group', true)->pluck('id')->values()->all();

        $filterQuery = array_filter(array_merge(
            [
                'view' => $viewMode,
                'type' => $selectedType,
                'root' => $selectedRoot,
            ],
            $viewMode === 'balance' ? (
                $range === 'lifetime'
                    ? ['range' => 'lifetime']
                    : [
                        'range' => $range,
                        'from' => $from->toDateString(),
                        'to' => $to->toDateString(),
                    ]
            ) : []
        ));

        return view('admin.finance.accounts', compact(
            'roots',
            'allAccounts',
            'accountMap',
            'groupAccounts',
            'selectedRoot',
            'validRoots',
            'stats',
            'groupIds',
            'selectedType',
            'viewMode',
            'structureTypeCards',
            'typeCards',
            'from',
            'to',
            'range',
            'rangeOptions',
            'periodLabel',
            'currencyCode',
            'balancePeriod',
            'balanceClosing',
            'netAssets',
            'filterQuery',
            'coaSummary',
        ));
    }

    public function create(Request $request, AccountOpeningBalanceService $openingBalances, AccountPathService $paths)
    {
        $parent = $request->query('parent_id')
            ? Account::groups()->find($request->query('parent_id'))
            : null;

        $suggestedType = $parent?->type ?: 'asset';
        $account = new Account([
            'is_group' => false,
            'is_active' => true,
            'parent_id' => $parent?->id,
            'type' => $suggestedType,
            // LOCAL-PENDING-PUSH: auto-generated locked code on create — keep on next push.
            'code' => $paths->nextChildCode($parent),
        ]);

        return view('admin.finance.accounts_edit', [
            'account' => $account,
            'groupAccounts' => Account::query()->groups()->orderBy('code')->get(),
            'parent' => $parent,
            'codeLocked' => true,
            'nextCodeUrl' => route('admin.accounts.next-code'),
            // LOCAL-PENDING-PUSH: opening balance UI props — keep on next push.
            'canSetOpeningBalance' => $openingBalances->supports($account),
            'openingBalance' => null,
        ]);
    }

    /**
     * LOCAL-PENDING-PUSH: JSON helper for locked auto codes when parent changes — keep on next push.
     */
    public function nextCode(Request $request, AccountPathService $paths)
    {
        $parent = $request->query('parent_id')
            ? Account::groups()->find($request->query('parent_id'))
            : null;

        return response()->json([
            'code' => $paths->nextChildCode($parent),
            'type' => $parent?->type,
            'report_root' => $parent?->report_root,
        ]);
    }

    public function store(Request $request, AccountPathService $paths, AccountResolver $resolver, AccountOpeningBalanceService $openingBalances)
    {
        $data = $this->validated($request, null, lockCode: true);
        $opening = $this->validatedOpeningBalance($request);
        $parent = ! empty($data['parent_id']) ? Account::find($data['parent_id']) : null;

        if ($parent && ! $parent->is_group) {
            return back()->withErrors(['parent_id' => 'Parent must be a group account.'])->withInput();
        }

        // LOCAL-PENDING-PUSH: always assign server-side auto code — keep on next push.
        $data['code'] = $paths->nextChildCode($parent);

        if ($parent) {
            $data['type'] = $data['type'] ?: ($parent->type ?: 'asset');
            $data['report_root'] = $data['report_root'] ?: $parent->report_root;
        }

        if (! $data['is_group'] && empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name'], '_');
        }

        if ($data['is_group']) {
            $data['slug'] = null;
        }

        $account = Account::create($data);
        $paths->assignHierarchy($account, $parent);
        $account->save();
        $paths->refresh($account);
        $resolver->forget();

        // LOCAL-PENDING-PUSH: sync ledger opening balance after create — keep on next push.
        try {
            $this->applyOpeningBalance($openingBalances, $account->fresh(), $opening);
        } catch (InvalidArgumentException|AccountingPeriodClosedException $e) {
            return redirect()
                ->route('admin.accounts.edit', $account)
                ->with('status', 'Account created.')
                ->withErrors(['opening_balance' => $e->getMessage()]);
        }

        return redirect()->route('admin.accounts.index')->with('status', 'Account created.');
    }

    public function show(Account $account, AccountOpeningBalanceService $openingBalances)
    {
        $account->load(['parent', 'children']);

        $journalLineCount = JournalEntryLine::where('account_id', $account->id)->count();
        $legacyLineCount = LedgerEntry::where('account', $account->name)->count();
        $balance = $account->rollupBalance();
        $currencyCode = config('app.currency', 'BDT');
        // LOCAL-PENDING-PUSH: opening balance + history on account show — keep on next push.
        $canSetOpeningBalance = $openingBalances->supports($account);
        $openingBalance = $canSetOpeningBalance ? $openingBalances->current($account) : null;
        $openingHistory = $canSetOpeningBalance ? $openingBalances->history($account) : collect();

        return view('admin.finance.accounts_show', compact(
            'account',
            'journalLineCount',
            'legacyLineCount',
            'balance',
            'currencyCode',
            'canSetOpeningBalance',
            'openingBalance',
            'openingHistory',
        ));
    }

    public function edit(Account $account, AccountOpeningBalanceService $openingBalances)
    {
        $currentOpening = $openingBalances->supports($account)
            ? $openingBalances->current($account)
            : null;

        return view('admin.finance.accounts_edit', [
            'account' => $account,
            'groupAccounts' => Account::query()->groups()->where('id', '!=', $account->id)->orderBy('code')->get(),
            'parent' => $account->parent,
            // LOCAL-PENDING-PUSH: codes stay locked after create — keep on next push.
            'codeLocked' => true,
            'nextCodeUrl' => null,
            // LOCAL-PENDING-PUSH: opening balance UI props — keep on next push.
            'canSetOpeningBalance' => $openingBalances->supports($account),
            'openingBalance' => $currentOpening,
        ]);
    }

    public function update(Request $request, Account $account, AccountPathService $paths, AccountResolver $resolver, AccountOpeningBalanceService $openingBalances)
    {
        $data = $this->validated($request, $account, lockCode: true);
        $opening = $this->validatedOpeningBalance($request);
        // LOCAL-PENDING-PUSH: never allow code edits after create — keep on next push.
        unset($data['code']);

        if ($data['name'] !== $account->name && (
            LedgerEntry::where('account', $account->name)->exists()
            || JournalEntryLine::where('account_id', $account->id)->exists()
        )) {
            return redirect()
                ->route('admin.accounts.edit', $account)
                ->withErrors(['name' => 'Accounts referenced by ledger entries cannot be renamed.']);
        }

        if (! empty($data['parent_id']) && (int) $data['parent_id'] === (int) $account->id) {
            return back()->withErrors(['parent_id' => 'An account cannot be its own parent.'])->withInput();
        }

        $parent = ! empty($data['parent_id']) ? Account::find($data['parent_id']) : null;
        if ($parent && ! $parent->is_group) {
            return back()->withErrors(['parent_id' => 'Parent must be a group account.'])->withInput();
        }

        if ($data['is_group']) {
            $data['slug'] = null;
        } elseif (empty($data['slug']) && ! $account->slug) {
            $data['slug'] = Str::slug($data['name'], '_');
        }

        $account->update($data);
        $paths->assignHierarchy($account->fresh(), $parent);
        $account->save();
        $paths->refresh($account);
        $resolver->forget();

        // LOCAL-PENDING-PUSH: sync ledger opening balance after update — keep on next push.
        try {
            $this->applyOpeningBalance($openingBalances, $account->fresh(), $opening);
        } catch (InvalidArgumentException|AccountingPeriodClosedException $e) {
            return redirect()
                ->route('admin.accounts.edit', $account)
                ->with('status', 'Account updated.')
                ->withErrors(['opening_balance' => $e->getMessage()]);
        }

        return redirect()->route('admin.accounts.index')->with('status', 'Account updated.');
    }

    public function destroy(Account $account)
    {
        if ($account->children()->exists()) {
            return redirect()
                ->route('admin.accounts.index')
                ->with('error', 'Remove or reassign child accounts before deleting a group.');
        }

        if (LedgerEntry::where('account', $account->name)->exists() || JournalEntryLine::where('account_id', $account->id)->exists()) {
            return redirect()
                ->route('admin.accounts.index')
                ->with('error', 'Account is referenced by ledger entries and cannot be deleted.');
        }

        $account->delete();

        return redirect()->route('admin.accounts.index')->with('status', 'Account deleted.');
    }

    /**
     * LOCAL-PENDING-PUSH: chart-wide opening balances screen — keep on next push.
     */
    public function openingBalances(AccountOpeningBalanceService $openingBalances)
    {
        $chart = $openingBalances->chartRows();
        $currencyCode = config('app.currency', 'BDT');
        $grouped = $chart['rows']->groupBy(fn (array $row) => $row['account']->type);

        return view('admin.finance.accounts_opening_balances', [
            'grouped' => $grouped,
            'totalDebit' => $chart['total_debit'],
            'totalCredit' => $chart['total_credit'],
            'asOf' => $chart['as_of'],
            'currencyCode' => $currencyCode,
            'difference' => round($chart['total_debit'] - $chart['total_credit'], 2),
        ]);
    }

    /**
     * LOCAL-PENDING-PUSH: save all COA opening balances — keep on next push.
     */
    public function saveOpeningBalances(Request $request, AccountOpeningBalanceService $openingBalances)
    {
        $data = $request->validate([
            'opening' => ['nullable', 'array'],
            'opening.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $result = $openingBalances->syncMany($data['opening'] ?? []);
        } catch (InvalidArgumentException|AccountingPeriodClosedException $e) {
            return redirect()
                ->route('admin.accounts.opening-balances')
                ->withErrors(['opening' => $e->getMessage()])
                ->withInput();
        }

        $parts = [];
        if ($result['updated'] > 0) {
            $parts[] = $result['updated'].' updated';
        }
        if ($result['cleared'] > 0) {
            $parts[] = $result['cleared'].' cleared';
        }

        $status = $parts === []
            ? 'No opening balances changed.'
            : 'Opening balances saved ('.implode(', ', $parts).').';

        return redirect()
            ->route('admin.accounts.opening-balances')
            ->with('status', $status);
    }

    protected function validated(Request $request, ?Account $account = null, bool $lockCode = false): array
    {
        $accountId = $account?->id ?? $request->route('account')?->id;

        $rules = [
            'parent_id' => ['nullable', 'exists:accounts,id'],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('accounts', 'name')->ignore($accountId),
            ],
            'slug' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('accounts', 'slug')->ignore($accountId),
            ],
            'type' => 'required|in:asset,liability,equity,income,expense',
            'report_root' => ['nullable', Rule::in(Account::REPORT_ROOTS)],
            'is_group' => 'sometimes|boolean',
            'is_active' => 'sometimes|boolean',
        ];

        // LOCAL-PENDING-PUSH: when codes are locked, do not require/accept client code — keep on next push.
        if (! $lockCode) {
            $rules['code'] = [
                'required',
                'string',
                'max:50',
                Rule::unique('accounts', 'code')->ignore($accountId),
            ];
        }

        return $request->validate($rules) + [
            'is_group' => $request->boolean('is_group'),
            'is_active' => $request->boolean('is_active', true),
        ];
    }

    /**
     * LOCAL-PENDING-PUSH: opening-balance request validation — keep on next push.
     *
     * @return array{amount: ?float, submitted: bool}
     */
    protected function validatedOpeningBalance(Request $request): array
    {
        $data = $request->validate([
            'opening_balance' => ['nullable', 'numeric', 'min:0'],
        ]);

        return [
            'amount' => array_key_exists('opening_balance', $data) && $data['opening_balance'] !== null && $data['opening_balance'] !== ''
                ? (float) $data['opening_balance']
                : null,
            'submitted' => $request->has('opening_balance_submitted'),
        ];
    }

    /**
     * LOCAL-PENDING-PUSH: apply opening balance when the form section was shown — keep on next push.
     *
     * @param  array{amount: ?float, submitted: bool}  $opening
     */
    protected function applyOpeningBalance(AccountOpeningBalanceService $openingBalances, Account $account, array $opening): void
    {
        if (! $openingBalances->supports($account)) {
            $openingBalances->clear($account);

            return;
        }

        if (! $opening['submitted']) {
            return;
        }

        $openingBalances->sync(
            $account,
            $opening['amount'] ?? 0,
            null
        );
    }
}

