<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\AgentAdvance;
use App\Models\AgentCommissionRule;
use App\Models\AgentCommissionSettlement;
use App\Models\AgentPriceList;
use App\Models\AgentMasterOption;
use App\Models\KycDocumentType;
use App\Models\SalesMasterOption;
use App\Support\AgentNumber;
use App\Models\Order;
use App\Models\User;
use App\Services\Accounting\PaymentInstrumentService;
use App\Support\AgentCommissionSync;
use App\Support\AgentCreditSummary;
use App\Support\AgentKycDocuments;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AgentController extends Controller
{
    public function __construct(
        protected PaymentInstrumentService $paymentInstruments
    ) {
    }

    public function index(Request $request)
    {
        $search = $request->query('q');

        $agents = Agent::query()
            ->with('commissions')
            ->select('agents.*')
            ->selectSub(
                AgentAdvance::query()
                    ->selectRaw('COALESCE(SUM(amount - applied_amount), 0)')
                    ->whereColumn('agent_id', 'agents.id')
                    ->whereIn('status', ['open', 'partial']),
                'open_advance_balance'
            )
            ->when(filled($search), function ($query) use ($search) {
                $term = '%' . $search . '%';
                $query->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('phone', 'like', $term)
                        ->orWhere('area', 'like', $term)
                        ->orWhere('zone', 'like', $term)
                        ->orWhere('district', 'like', $term)
                        ->orWhere('special_code', 'like', $term);
                });
            })
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $agentStats = [
            'total' => Agent::query()->count(),
            'distributors' => Agent::query()->where('channel', 'distributor')->count(),
            'dealers' => Agent::query()->where('channel', 'dealer')->count(),
            'sub_dealers' => Agent::query()->where('channel', 'sub_dealer')->count(),
        ];

        return view('admin.agents.index', compact('agents', 'search', 'agentStats'));
    }

    public function create()
    {
        return view('admin.agents.create', $this->agentFormData());
    }

    public function store(Request $request)
    {
        $data = $this->validatedAgent($request);
        $category = AgentMasterOption::findCode(AgentMasterOption::CATEGORY, $data['channel'] ?? null);
        if ($category && ! $category->allows_credit) {
            $data['credit_limit'] = 0;
        }
        $number = AgentNumber::next($data['zone'] ?? null, $data['area'] ?? null);
        $data['special_code'] = $number;
        $data['location_code'] = $number;

        $kycDocuments = AgentKycDocuments::syncFromRequest($request, []);
        $data['kyc_documents'] = $kycDocuments !== [] ? $kycDocuments : null;

        $agent = Agent::create($data);
        $commissionRate = $category && ! $category->earns_commission
            ? 0
            : ($request->input('commission_rate') ?? AgentCommissionSync::defaultRateForForm());
        AgentCommissionSync::sync($agent, $commissionRate);

        return redirect()->route('admin.agents.index')->with('status', 'Agent saved.');
    }

    public function edit(Agent $agent)
    {
        $agent->load('commissions');
        $kycDocuments = AgentKycDocuments::normalizeList($agent->kyc_documents);
        $commissionRate = AgentCommissionSync::rateForForm($agent);

        return view('admin.agents.edit', array_merge($this->agentFormData($agent), [
            'agent' => $agent,
            'kycDocuments' => $kycDocuments,
            'commissionRate' => $commissionRate,
        ]));
    }

    public function show(Request $request, Agent $agent)
    {
        $agent->load(['parent', 'orders', 'commissions']);
        $kycDocuments = AgentKycDocuments::normalizeList($agent->kyc_documents);
        $tabQuery = $request->query('tab');
        $tab = in_array($tabQuery, ['commission', 'commercial'], true) ? 'commission' : 'profile';

        $commercial = AgentCommissionSync::summary($agent);
        $credit = AgentCreditSummary::forAgent($agent);
        $defaultInstrument = $this->paymentInstruments->defaultInstrument();

        return view('admin.agents.show', [
            'agent' => $agent,
            'kycDocuments' => $kycDocuments,
            'tab' => $tab,
            'commercial' => $commercial,
            'credit' => $credit,
            'paymentCategories' => $this->paymentInstruments->categoriesForDepositSelect(),
            'defaultPaymentInstrumentId' => $defaultInstrument?->id,
        ]);
    }

    public function update(Request $request, Agent $agent)
    {
        $data = $this->validatedAgent($request, $agent);
        $category = AgentMasterOption::findCode(AgentMasterOption::CATEGORY, $data['channel'] ?? null);
        if ($category && ! $category->allows_credit) {
            $data['credit_limit'] = 0;
        }
        $data['special_code'] = filled($agent->special_code)
            ? $agent->special_code
            : AgentNumber::next($data['zone'] ?? null, $data['area'] ?? null);
        $data['location_code'] = filled($agent->location_code) ? $agent->location_code : $data['special_code'];

        $kycDocuments = AgentKycDocuments::syncFromRequest($request, $agent->kyc_documents);
        $data['kyc_documents'] = $kycDocuments !== [] ? $kycDocuments : null;

        $agent->update($data);
        AgentCommissionSync::sync(
            $agent,
            $category && ! $category->earns_commission ? 0 : $request->input('commission_rate')
        );

        return redirect()->route('admin.agents.index')->with('status', 'Agent updated.');
    }

    public function updateCredit(Request $request, Agent $agent)
    {
        $data = $request->validate([
            'credit_limit' => 'nullable|numeric|min:0',
        ]);

        $agent->update([
            'credit_limit' => $data['credit_limit'] ?? 0,
        ]);

        return redirect()
            ->route('admin.agents.show', ['agent' => $agent, 'tab' => 'commission'])
            ->with('status', 'Credit limit updated.');
    }

    public function destroy(Agent $agent)
    {
        $blockingHistory = $this->deletionBlockingHistory($agent->id);

        if ($blockingHistory !== []) {
            return redirect()
                ->route('admin.agents.index')
                ->withErrors([
                    'agent' => 'This agent has historical records (' . implode(', ', $blockingHistory) . ') and cannot be deleted. Disable or reassign it instead.',
                ]);
        }

        if (Order::where('agent_id', $agent->id)->exists()) {
            return redirect()->route('admin.agents.index')
                ->with('error', 'Agent has orders and cannot be deleted. Consider disabling or reassigning instead.');
        }

        User::where('agent_id', $agent->id)->update(['agent_id' => null]);

        AgentPriceList::where('agent_id', $agent->id)->delete();
        AgentCommissionRule::where('agent_id', $agent->id)->delete();
        AgentCommissionSettlement::where('agent_id', $agent->id)->delete();

        $agent->delete();

        return redirect()->route('admin.agents.index')->with('status', 'Agent deleted and any linked user accounts were unassigned.');
    }

    protected function validatedAgent(Request $request, ?Agent $agent = null): array
    {
        $data = $request->validate([
            'name' => 'required|string',
            'email' => 'nullable|email',
            'phone' => 'nullable|string',
            'area' => ['nullable', 'string', 'max:255', Rule::in($this->allowedMasterNames(AgentMasterOption::AREA, $agent?->area))],
            'zone' => ['nullable', 'string', 'max:255', Rule::in($this->allowedMasterNames(AgentMasterOption::ZONE, $agent?->zone))],
            'channel' => ['required', Rule::exists('agent_master_options', 'code')->where('kind', AgentMasterOption::CATEGORY)],
            'district' => ['nullable', 'string', 'max:255', Rule::in(SalesMasterOption::names(SalesMasterOption::DISTRICT))],
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'credit_limit' => 'nullable|numeric|min:0',
            'commission_rate' => 'nullable|numeric|min:0|max:100',
            'withholding_rate' => 'nullable|numeric|min:0|max:100',
            'kyc_new' => 'nullable|array',
            'kyc_new.*.type_id' => 'nullable|string|max:100',
            'kyc_new.*.custom_type' => 'nullable|string|max:100',
            'kyc_new.*.file' => 'nullable|file|max:' . AgentKycDocuments::MAX_FILE_KB,
            'kyc_keep' => 'nullable|array',
            'kyc_keep.*' => 'string',
            'parent_id' => ['nullable', 'exists:agents,id', function (string $attribute, mixed $value, \Closure $fail) use ($agent) {
                if (! $value || (int) $value === (int) $agent?->parent_id) {
                    return;
                }

                $parent = Agent::query()->find($value);
                $category = AgentMasterOption::findCode(AgentMasterOption::CATEGORY, $parent?->channel);
                if ($category && ! $category->can_have_children) {
                    $fail('This agent cannot have other agents under it.');
                }
            }],
            'bank_account_name' => 'nullable|string|max:255',
            'bank_account_number' => 'nullable|string|max:64',
            'bank_name' => 'nullable|string|max:255',
            'bank_branch' => 'nullable|string|max:255',
            'bank_routing' => 'nullable|string|max:64',
            'bank_notes' => 'nullable|string|max:1000',
            'is_active' => 'sometimes|boolean',
        ]);

        if ($request->has('is_active')) {
            $data['is_active'] = $request->boolean('is_active');
        }

        // DB columns are NOT NULL — empty form fields must become 0, not null.
        foreach (['credit_limit', 'withholding_rate'] as $numericField) {
            $data[$numericField] = array_key_exists($numericField, $data)
                && $data[$numericField] !== null
                && $data[$numericField] !== ''
                ? (float) $data[$numericField]
                : 0.0;
        }

        $data['bank_details'] = Agent::composeBank([
            'account_name' => $data['bank_account_name'] ?? null,
            'account_number' => $data['bank_account_number'] ?? null,
            'bank_name' => $data['bank_name'] ?? null,
            'branch' => $data['bank_branch'] ?? null,
            'routing' => $data['bank_routing'] ?? null,
            'notes' => $data['bank_notes'] ?? null,
        ]);

        unset(
            $data['kyc_new'],
            $data['kyc_keep'],
            $data['commission_rate'],
            $data['bank_account_name'],
            $data['bank_account_number'],
            $data['bank_name'],
            $data['bank_branch'],
            $data['bank_routing'],
            $data['bank_notes']
        );

        $data['district'] = filled($data['district'] ?? null) ? trim($data['district']) : null;
        $data['zone'] = filled($data['zone'] ?? null) ? trim($data['zone']) : null;
        $data['area'] = filled($data['area'] ?? null) ? trim($data['area']) : null;

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    protected function agentFormData(?Agent $agent = null): array
    {
        $categories = AgentMasterOption::query()->kind(AgentMasterOption::CATEGORY)->get();
        $parentCodes = $categories->where('can_have_children', true)->pluck('code')->all();

        $parents = Agent::query()
            ->when($agent, fn ($query) => $query->where('id', '!=', $agent->id))
            ->where(function ($query) use ($parentCodes, $agent) {
                if ($parentCodes !== []) {
                    $query->whereIn('channel', $parentCodes);
                } else {
                    $query->whereRaw('0 = 1');
                }

                if ($agent?->parent_id) {
                    $query->orWhere('id', $agent->parent_id);
                }
            })
            ->orderBy('name')
            ->get();

        return [
            'categories' => $categories,
            'zones' => AgentMasterOption::names(AgentMasterOption::ZONE),
            'areas' => AgentMasterOption::names(AgentMasterOption::AREA),
            'parents' => $parents,
            'kycDocumentTypes' => KycDocumentType::ordered()->get(),
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function allowedMasterNames(string $kind, ?string $current): array
    {
        $names = AgentMasterOption::names($kind);
        if (filled($current) && ! in_array($current, $names, true)) {
            $names[] = $current;
        }

        return $names;
    }

    protected function deletionBlockingHistory(int $agentId): array
    {
        $checks = [
            'customer_gifts' => 'customer gifts',
            'visit_plans' => 'visit plans',
        ];

        $found = [];

        foreach ($checks as $table => $label) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            if (DB::table($table)->where('agent_id', $agentId)->exists()) {
                $found[] = $label;
            }
        }

        return $found;
    }
}
