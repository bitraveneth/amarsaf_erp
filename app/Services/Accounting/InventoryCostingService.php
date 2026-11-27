<?php

namespace App\Services\Accounting;

use App\Models\InventoryValuation;
use App\Models\JournalEntryLine;
use App\Models\Product;
use App\Models\StockEntry;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class InventoryCostingService
{
    public function __construct(
        protected ProductLedgerResolver $productLedgers
    ) {
    }

    public function receive(int $productId, int $warehouseId, float $quantity, float $unitCost): InventoryValuation
    {
        if ($quantity <= 0 || $unitCost < 0) {
            throw new \InvalidArgumentException('Invalid inventory receipt quantities.');
        }

        $valuation = InventoryValuation::firstOrNew([
            'product_id' => $productId,
            'warehouse_id' => $warehouseId,
        ]);

        $incomingValue = round($quantity * $unitCost, 2);
        $newQty = round((float) $valuation->quantity_on_hand + $quantity, 4);
        $newValue = round((float) $valuation->total_value + $incomingValue, 2);

        $valuation->quantity_on_hand = $newQty;
        $valuation->total_value = $newValue;
        $valuation->avg_unit_cost = $newQty > 0 ? round($newValue / $newQty, 4) : 0;
        $valuation->save();

        return $valuation;
    }

    public function issue(int $productId, int $warehouseId, float $quantity): float
    {
        if ($quantity <= 0) {
            return 0.0;
        }

        $valuation = InventoryValuation::where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->lockForUpdate()
            ->first();

        if (! $valuation || (float) $valuation->quantity_on_hand <= 0) {
            $fallback = $this->fallbackUnitCost($productId);

            return round($quantity * $fallback, 2);
        }

        $avgCost = (float) $valuation->avg_unit_cost;
        $availableQty = (float) $valuation->quantity_on_hand;
        $issueQty = min($quantity, $availableQty);
        $issueValue = round($issueQty * $avgCost, 2);

        $valuation->quantity_on_hand = round($availableQty - $issueQty, 4);
        $valuation->total_value = round(max(0, (float) $valuation->total_value - $issueValue), 2);

        if ((float) $valuation->quantity_on_hand <= 0.0001) {
            $valuation->quantity_on_hand = 0;
            $valuation->total_value = 0;
            $valuation->avg_unit_cost = 0;
        } else {
            $valuation->avg_unit_cost = round((float) $valuation->total_value / (float) $valuation->quantity_on_hand, 4);
        }

        $valuation->save();

        if ($issueQty < $quantity) {
            $remaining = $quantity - $issueQty;
            $issueValue += round($remaining * $this->fallbackUnitCost($productId), 2);
        }

        return $issueValue;
    }

    public function issueAcrossWarehouses(int $productId, float $quantity): array
    {
        $remaining = $quantity;
        $totalCost = 0.0;
        $breakdown = [];

        while ($remaining > 0.0001) {
            $valuation = InventoryValuation::where('product_id', $productId)
                ->where('quantity_on_hand', '>', 0)
                ->orderBy('warehouse_id')
                ->lockForUpdate()
                ->first();

            if (! $valuation) {
                $fallbackCost = round($remaining * $this->fallbackUnitCost($productId), 2);
                $totalCost += $fallbackCost;
                $breakdown[] = ['warehouse_id' => null, 'quantity' => $remaining, 'cost' => $fallbackCost];
                break;
            }

            $take = min($remaining, (float) $valuation->quantity_on_hand);
            $cost = $this->issue($productId, (int) $valuation->warehouse_id, $take);
            $totalCost += $cost;
            $remaining -= $take;
            $breakdown[] = [
                'warehouse_id' => (int) $valuation->warehouse_id,
                'quantity' => $take,
                'cost' => $cost,
            ];
        }

        return [
            'total_cost' => round($totalCost, 2),
            'breakdown' => $breakdown,
        ];
    }

    public function inventoryAccountFor(?Product $product): string
    {
        return $this->inventoryAccountKey($product);
    }

    public function inventoryAccountKey(?Product $product): string
    {
        return $this->productLedgers->inventoryAccountKey($product);
    }

    public function valuationReport(?Carbon $asOf = null): Collection
    {
        $rows = InventoryValuation::with(['product', 'warehouse'])
            ->where('quantity_on_hand', '>', 0)
            ->orderBy('warehouse_id')
            ->orderBy('product_id')
            ->get()
            ->map(function (InventoryValuation $row) {
                return [
                    'product' => $row->product,
                    'warehouse' => $row->warehouse,
                    'quantity' => (float) $row->quantity_on_hand,
                    'avg_unit_cost' => (float) $row->avg_unit_cost,
                    'total_value' => (float) $row->total_value,
                    'inventory_account' => $this->inventoryAccountFor($row->product),
                ];
            });

        if ($rows->isNotEmpty()) {
            return $rows;
        }

        // Demo / legacy stock often lives in stock_entries without costing rows.
        return $this->valuationReportFromStockEntries($asOf);
    }

    public function operationalStockValue(?Carbon $asOf = null): float
    {
        $fromValuations = (float) InventoryValuation::sum('total_value');
        if ($fromValuations > 0) {
            return $fromValuations;
        }

        return round((float) $this->valuationReportFromStockEntries($asOf)->sum('total_value'), 2);
    }

    public function ledgerInventoryBalance(?Carbon $asOf = null): float
    {
        return round(
            $this->ledgerBalanceForKeys(['raw_materials', 'finished_goods', 'wip'], $asOf),
            2
        );
    }

    /**
     * @return array{
     *     categories: array<string, array{key: string, label: string, operational: float, gl: float, variance: float, rows: Collection}>,
     *     operationalValue: float,
     *     ledgerValue: float,
     *     variance: float,
     *     rows: Collection
     * }
     */
    public function valuationSummary(?Carbon $asOf = null): array
    {
        $rows = $this->valuationReport($asOf);
        $catalog = $this->inventoryCategoryCatalog();

        foreach ($catalog as $key => $category) {
            $catalog[$key]['rows'] = collect();
            $catalog[$key]['operational'] = 0.0;
        }

        foreach ($rows as $row) {
            $bucket = $this->normalizeInventoryCategory($row['inventory_account']);
            $catalog[$bucket]['operational'] = round($catalog[$bucket]['operational'] + $row['total_value'], 2);
            $catalog[$bucket]['rows']->push($row);
        }

        foreach ($catalog as $key => $category) {
            $catalog[$key]['gl'] = $this->ledgerBalanceForKeys([$key], $asOf);
            $catalog[$key]['variance'] = round($catalog[$key]['operational'] - $catalog[$key]['gl'], 2);
        }

        $operationalValue = round((float) $rows->sum('total_value'), 2);
        $ledgerValue = $this->ledgerInventoryBalance($asOf);

        return [
            'categories' => $catalog,
            'operationalValue' => $operationalValue,
            'ledgerValue' => $ledgerValue,
            'variance' => round($operationalValue - $ledgerValue, 2),
            'rows' => $rows,
        ];
    }

    protected function valuationReportFromStockEntries(?Carbon $asOf = null): Collection
    {
        $entries = StockEntry::with(['product', 'warehouse'])
            ->where('status', 'available')
            ->where('quantity', '>', 0)
            ->when($asOf, fn ($q) => $q->whereDate('created_at', '<=', $asOf->toDateString()))
            ->orderBy('warehouse_id')
            ->orderBy('product_id')
            ->get()
            ->groupBy(fn (StockEntry $entry) => $entry->product_id . ':' . $entry->warehouse_id);

        return $entries->map(function (Collection $group) {
            /** @var StockEntry $first */
            $first = $group->first();
            $quantity = round((float) $group->sum('quantity'), 4);
            $unitCost = $this->fallbackUnitCost((int) $first->product_id);

            return [
                'product' => $first->product,
                'warehouse' => $first->warehouse,
                'quantity' => $quantity,
                'avg_unit_cost' => $unitCost,
                'total_value' => round($quantity * $unitCost, 2),
                'inventory_account' => $this->inventoryAccountFor($first->product),
            ];
        })->filter(fn (array $row) => $row['quantity'] > 0)->values();
    }

    protected function inventoryCategoryCatalog(): array
    {
        return [
            'raw_materials' => [
                'key' => 'raw_materials',
                'label' => 'Raw materials',
                'operational' => 0.0,
                'gl' => 0.0,
                'variance' => 0.0,
                'rows' => collect(),
            ],
            'finished_goods' => [
                'key' => 'finished_goods',
                'label' => 'Finished goods',
                'operational' => 0.0,
                'gl' => 0.0,
                'variance' => 0.0,
                'rows' => collect(),
            ],
            'wip' => [
                'key' => 'wip',
                'label' => 'Work in progress',
                'operational' => 0.0,
                'gl' => 0.0,
                'variance' => 0.0,
                'rows' => collect(),
            ],
        ];
    }

    protected function normalizeInventoryCategory(string $accountSlug): string
    {
        if (in_array($accountSlug, ['raw_materials', 'packing_materials', 'purchases'], true)) {
            return 'raw_materials';
        }

        if ($accountSlug === 'wip') {
            return 'wip';
        }

        return 'finished_goods';
    }

    protected function ledgerBalanceForKeys(array $keys, ?Carbon $asOf = null): float
    {
        $slugs = collect($keys)
            ->map(fn (string $key) => config("accounting.accounts.{$key}"))
            ->filter()
            ->unique()
            ->values();

        $accountIds = \App\Models\Account::query()
            ->whereIn('slug', $slugs)
            ->pluck('id');

        if ($accountIds->isEmpty()) {
            return 0.0;
        }

        $postedThrough = function ($query) use ($asOf) {
            $query->inLedger()
                ->when($asOf, fn ($q) => $q->whereDate('entry_date', '<=', $asOf->toDateString()));
        };

        $debits = (float) JournalEntryLine::whereIn('account_id', $accountIds)
            ->whereHas('journalEntry', $postedThrough)
            ->sum('debit');

        $credits = (float) JournalEntryLine::whereIn('account_id', $accountIds)
            ->whereHas('journalEntry', $postedThrough)
            ->sum('credit');

        return round($debits - $credits, 2);
    }

    /**
     * Company-wide weighted average unit cost for a product (all warehouses).
     * Falls back to product standard_cost when no stock valuation exists.
     */
    public function weightedAverageUnitCost(int $productId): float
    {
        $agg = InventoryValuation::query()
            ->where('product_id', $productId)
            ->where('quantity_on_hand', '>', 0)
            ->selectRaw('COALESCE(SUM(quantity_on_hand), 0) as qty, COALESCE(SUM(total_value), 0) as value')
            ->first();

        $qty = (float) ($agg->qty ?? 0);
        $value = (float) ($agg->value ?? 0);

        if ($qty > 0.0001) {
            return round($value / $qty, 4);
        }

        return $this->fallbackUnitCost($productId);
    }

    /**
     * @param  array<int, int>|Collection<int, int>  $productIds
     * @return array<int, float> product_id => WAC
     */
    public function weightedAverageUnitCosts(array|Collection $productIds): array
    {
        $ids = collect($productIds)->map(fn ($id) => (int) $id)->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return [];
        }

        $aggs = InventoryValuation::query()
            ->whereIn('product_id', $ids)
            ->where('quantity_on_hand', '>', 0)
            ->selectRaw('product_id, SUM(quantity_on_hand) as qty, SUM(total_value) as value')
            ->groupBy('product_id')
            ->get()
            ->keyBy('product_id');

        $products = Product::whereIn('id', $ids)->get()->keyBy('id');
        $result = [];

        foreach ($ids as $id) {
            $agg = $aggs->get($id);
            $qty = (float) ($agg->qty ?? 0);
            $value = (float) ($agg->value ?? 0);

            if ($qty > 0.0001) {
                $result[$id] = round($value / $qty, 4);
            } else {
                $result[$id] = (float) ($products->get($id)?->standard_cost ?? 0);
            }
        }

        return $result;
    }

    protected function fallbackUnitCost(int $productId): float
    {
        $product = Product::find($productId);

        return (float) ($product?->standard_cost ?? 0);
    }
}
