<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BillOfMaterial;
use App\Models\BomItem;
use App\Models\Product;
use App\Models\StockEntry;
use App\Services\Accounting\InventoryCostingService;
use App\Services\Manufacturing\ManufacturingNotificationService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BomController extends Controller
{
    public function index(Request $request)
    {
        $statusFilter = $request->query('status');
        $allowed = ['active', 'inactive'];

        $bomsQuery = BillOfMaterial::with(['product', 'items.component'])
            ->withCount('items')
            ->orderByDesc('id');

        if (in_array($statusFilter, $allowed, true)) {
            $bomsQuery->where('is_active', $statusFilter === 'active');
        } else {
            $statusFilter = null;
        }

        $boms = $bomsQuery->paginate(15)->withQueryString();

        $stats = [
            'total' => BillOfMaterial::count(),
            'active' => BillOfMaterial::where('is_active', true)->count(),
            'products' => BillOfMaterial::distinct('product_id')->count('product_id'),
            'components' => (int) BomItem::count(),
        ];

        return view('admin.boms.index', compact('boms', 'stats', 'statusFilter'));
    }

    public function show(BillOfMaterial $bom)
    {
        $bom->load(['product', 'items.component']);
        $bomUnitCost = $bom->computedMaterialUnitCost();
        $recipeCards = $this->recipeCards($bom, $bomUnitCost);

        return view('admin.boms.show', compact('bom', 'bomUnitCost', 'recipeCards'));
    }

    public function create(Request $request)
    {
        return view('admin.boms.create', $this->formViewData(null, $request));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, creating: true);
        $product = Product::findOrFail((int) $data['product_id']);
        $items = $this->normalizeItems($data['items']);

        if ($items->isEmpty()) {
            return back()->withInput()->withErrors(['items' => 'Add at least one component with a quantity greater than zero.']);
        }

        $this->validateBomItems((int) $data['product_id'], $items->all());

        $isDraft = $request->input('save_mode') === 'draft';
        $isActive = $isDraft ? false : $request->boolean('is_active');

        $defaultName = BillOfMaterial::activeForProduct((int) $product->id)
            ? BillOfMaterial::generateDefaultName($product, versioned: true)
            : BillOfMaterial::generateDefaultName($product);

        $bom = BillOfMaterial::create([
            'product_id' => $data['product_id'],
            'name' => filled($data['name'] ?? null) ? $data['name'] : $defaultName,
            'is_active' => $isActive,
            'notes' => $data['notes'] ?? null,
        ]);

        $this->syncActiveBom($bom);
        $this->syncItems($bom, $items->all());

        app(ManufacturingNotificationService::class)->notifyBomCreated($bom->fresh(['product', 'items']), $isActive);

        $message = $isDraft
            ? 'BOM saved as draft. Activate it when the recipe is ready for production.'
            : 'BOM created and activated for production.';

        return redirect()->route('admin.boms.show', $bom)->with('status', $message);
    }

    public function edit(BillOfMaterial $bom)
    {
        $bom->load('items.component');

        return view('admin.boms.edit', array_merge(
            $this->formViewData($bom),
            compact('bom'),
        ));
    }

    public function update(Request $request, BillOfMaterial $bom)
    {
        $data = $this->validated($request, creating: false);
        $items = $this->normalizeItems($data['items']);
        $wasActive = (bool) $bom->is_active;

        if ($items->isEmpty()) {
            return back()->withInput()->withErrors(['items' => 'Add at least one component with a quantity greater than zero.']);
        }

        $this->validateBomItems((int) $bom->product_id, $items->all());

        $bom->update([
            'name' => filled($data['name'] ?? null) ? $data['name'] : BillOfMaterial::generateDefaultName($bom->product),
            'is_active' => $request->boolean('is_active'),
            'notes' => $data['notes'] ?? null,
        ]);

        $this->syncActiveBom($bom);
        $this->syncItems($bom, $items->all());

        $bom->refresh();
        if (! $wasActive && $bom->is_active) {
            app(ManufacturingNotificationService::class)->notifyBomActivated($bom);
        }

        return redirect()->route('admin.boms.show', $bom)->with('status', 'BOM updated.');
    }

    public function destroy(BillOfMaterial $bom)
    {
        $bom->delete();

        return redirect()->route('admin.boms.index')->with('status', 'BOM deleted.');
    }

    protected function formViewData(?BillOfMaterial $bom = null, ?Request $request = null): array
    {
        $products = Product::where(function ($q) {
            $q->whereNull('product_type')->orWhere('product_type', 'finished');
        })
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $materials = Product::whereIn('product_type', ['raw', 'service', 'inhouse'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $initialRows = old('items');
        if ($initialRows === null && $bom) {
            $initialRows = $bom->items->map(fn (BomItem $item) => [
                'component_product_id' => (string) $item->component_product_id,
                'quantity' => (float) $item->quantity,
                'unit_cost' => $item->unit_cost !== null ? (float) $item->unit_cost : '',
                'unit' => $item->unit ?: ($item->component?->uom ?? ''),
            ])->values()->all();
        }
        if (empty($initialRows)) {
            $initialRows = [['component_product_id' => '', 'quantity' => 1, 'unit_cost' => '', 'unit' => '']];
        }

        $prefillProductId = $request?->query('product_id');
        $selectedProductId = (string) old('product_id', $bom?->product_id ?? $prefillProductId ?? '');
        $selectedProduct = $products->firstWhere('id', (int) $selectedProductId);

        $hasActiveForProduct = $selectedProduct
            ? BillOfMaterial::activeForProduct((int) $selectedProduct->id) !== null
            : false;

        $defaultName = $selectedProduct
            ? BillOfMaterial::generateDefaultName($selectedProduct, versioned: $hasActiveForProduct)
            : BillOfMaterial::generateDefaultName(new Product(['sku' => 'SKU', 'name' => 'Product']));

        $activeBomsByProduct = BillOfMaterial::query()
            ->where('is_active', true)
            ->with(['product'])
            ->withCount('items')
            ->get()
            ->mapWithKeys(fn (BillOfMaterial $activeBom) => [
                (string) $activeBom->product_id => [
                    'id' => $activeBom->id,
                    'name' => $activeBom->displayName(),
                    'items_count' => $activeBom->items_count,
                    'show_url' => route('admin.boms.show', $activeBom),
                    'edit_url' => route('admin.boms.edit', $activeBom),
                ],
            ])
            ->all();

        $productRecipesByProduct = BillOfMaterial::query()
            ->with(['product', 'items.component'])
            ->has('items')
            ->orderByDesc('id')
            ->get()
            ->groupBy(fn (BillOfMaterial $bom) => (string) $bom->product_id)
            ->map(fn ($boms) => $boms->map(fn (BillOfMaterial $template) => [
                'id' => $template->id,
                'code' => 'BOM #' . $template->id,
                'name' => $template->displayName(),
                'is_active' => (bool) $template->is_active,
                'items_count' => $template->items->count(),
                'material_unit_cost' => $template->computedMaterialUnitCost(),
                'updated_at' => $template->updated_at?->format('d M Y') ?? '',
                'show_url' => route('admin.boms.show', $template),
                'items' => $template->items->map(fn (BomItem $item) => [
                    'component_product_id' => (string) $item->component_product_id,
                    'component_sku' => $item->component?->sku ?? '',
                    'component_name' => $item->component?->name ?? '',
                    'component_type' => strtoupper($item->component?->product_type ?? 'raw'),
                    'quantity' => (float) $item->quantity,
                    'unit_cost' => $item->unit_cost !== null ? (float) $item->unit_cost : '',
                    'unit' => $item->unit ?: ($item->component?->uom ?? ''),
                ])->values()->all(),
            ])->values()->all())
            ->all();

        $prefillSourceBomId = $request?->query('from_bom');
        if ($prefillSourceBomId && $selectedProductId === '') {
            $sourceBom = BillOfMaterial::find($prefillSourceBomId);
            if ($sourceBom) {
                $selectedProductId = (string) $sourceBom->product_id;
            }
        }

        $referencedComponentIds = collect($productRecipesByProduct)
            ->flatten(1)
            ->pluck('items')
            ->flatten(1)
            ->pluck('component_product_id')
            ->merge(collect($initialRows)->pluck('component_product_id'))
            ->filter()
            ->unique()
            ->map(fn ($id) => (int) $id);

        $extraMaterials = Product::query()
            ->whereIn('id', $referencedComponentIds)
            ->whereNotIn('id', $materials->pluck('id'))
            ->orderBy('name')
            ->get();

        $materialsForForm = $materials->concat($extraMaterials)->sortBy('name')->values();

        $wacByProduct = app(InventoryCostingService::class)
            ->weightedAverageUnitCosts($materialsForForm->pluck('id')->all());

        // Prefill / refresh line costs from live WAC (not stale typed values).
        $initialRows = collect($initialRows)->map(function ($row) use ($wacByProduct) {
            $componentId = (int) ($row['component_product_id'] ?? 0);
            $wac = $componentId > 0 ? ($wacByProduct[$componentId] ?? null) : null;

            return [
                'component_product_id' => (string) ($row['component_product_id'] ?? ''),
                'quantity' => $row['quantity'] ?? 1,
                'unit_cost' => $wac !== null && $wac > 0 ? $wac : '',
                'unit' => $row['unit'] ?? '',
            ];
        })->values()->all();

        return [
            'products' => $products,
            'materials' => $materialsForForm,
            'formState' => [
                'products' => $products->map(fn (Product $p) => [
                    'id' => $p->id,
                    'sku' => $p->sku,
                    'name' => $p->name,
                ])->values()->all(),
                'materials' => $materialsForForm->map(fn (Product $p) => [
                    'id' => $p->id,
                    'sku' => $p->sku,
                    'name' => $p->name,
                    'uom' => $p->uom ?: 'piece',
                    'standard_cost' => $p->standard_cost !== null ? (float) $p->standard_cost : null,
                    'avg_unit_cost' => (float) ($wacByProduct[$p->id] ?? 0),
                    'type' => strtoupper($p->product_type ?? 'raw'),
                ])->values()->all(),
                'activeBomsByProduct' => $activeBomsByProduct,
                'productRecipesByProduct' => $productRecipesByProduct,
                'productBomCounts' => BillOfMaterial::query()
                    ->selectRaw('product_id, COUNT(*) as total')
                    ->groupBy('product_id')
                    ->pluck('total', 'product_id')
                    ->map(fn ($count) => (int) $count)
                    ->all(),
                'selectedProductId' => $selectedProductId,
                'bomName' => old('name', $bom?->name ?? $defaultName),
                'autoName' => old('auto_name', $bom ? '0' : '1') === '1',
                'notes' => old('notes', $bom?->notes ?? ''),
                'isActive' => (bool) old('is_active', $bom?->is_active ?? true),
                'materialUnitCost' => '',
                'lockProduct' => (bool) $bom,
                'materialSearch' => old('material_search', ''),
                'copyFromBomId' => old('copy_from_bom_id', $prefillSourceBomId ?? ''),
                'initialRows' => $initialRows,
                'currencyCode' => config('app.currency', 'BDT'),
            ],
        ];
    }

    protected function validated(Request $request, bool $creating): array
    {
        $rules = [
            'name' => 'nullable|string|max:255',
            'is_active' => 'sometimes|boolean',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.component_product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.0001',
            'items.*.unit_cost' => 'nullable|numeric|min:0', // ignored; overwritten from WAC
            'items.*.unit' => 'nullable|string|max:50',
        ];

        if ($creating) {
            $rules['product_id'] = 'required|exists:products,id';
        }

        return $request->validate($rules);
    }

    protected function normalizeItems(array $items)
    {
        $componentIds = collect($items)->pluck('component_product_id')->filter()->map(fn ($id) => (int) $id);
        $components = Product::whereIn('id', $componentIds)->get()->keyBy('id');
        $wacByProduct = app(InventoryCostingService::class)->weightedAverageUnitCosts($componentIds);

        return collect($items)
            ->map(function ($item) use ($components, $wacByProduct) {
                $componentId = (int) $item['component_product_id'];
                $component = $components->get($componentId);
                $wac = (float) ($wacByProduct[$componentId] ?? 0);

                return [
                    'component_product_id' => $componentId,
                    'quantity' => (float) $item['quantity'],
                    // LOCAL-PENDING-PUSH: force WAC; ignore client unit_cost — keep on next push.
                    'unit_cost' => $wac > 0 ? $wac : null,
                    'unit' => filled($item['unit'] ?? null)
                        ? $item['unit']
                        : ($component?->uom ?: 'piece'),
                ];
            })
            ->filter(fn ($item) => $item['quantity'] > 0)
            ->values();
    }

    protected function syncActiveBom(BillOfMaterial $bom): void
    {
        if (! $bom->is_active) {
            return;
        }

        BillOfMaterial::where('product_id', $bom->product_id)
            ->where('id', '!=', $bom->id)
            ->update(['is_active' => false]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function recipeCards(BillOfMaterial $bom, ?float $savedCost): array
    {
        $items = $bom->items->filter(fn (BomItem $item) => (float) $item->quantity > 0)->values();
        $componentIds = $items->pluck('component_product_id')->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
        $liveByProduct = app(InventoryCostingService::class)->weightedAverageUnitCosts($componentIds);

        $liveTotal = 0.0;
        foreach ($items as $item) {
            $liveTotal += (float) ($liveByProduct[(int) $item->component_product_id] ?? 0) * (float) $item->quantity;
        }
        $liveCost = $liveTotal > 0 ? round($liveTotal, 4) : null;

        if ($savedCost !== null && $liveCost !== null && abs($liveCost - $savedCost) < 0.005) {
            $liveCaption = 'Same as the saved recipe';
            $liveTone = 'success';
            $liveValue = 'neutral';
            $liveIcon = 'check';
        } elseif ($savedCost !== null && $liveCost !== null) {
            $delta = $liveCost - $savedCost;
            $liveCaption = 'BDT '.number_format(abs($delta), 2).($delta > 0 ? ' above the saved recipe' : ' below the saved recipe');
            $liveTone = 'orange';
            $liveValue = 'warning';
            $liveIcon = 'alert';
        } else {
            $liveCaption = 'No weighted average on these materials';
            $liveTone = 'orange';
            $liveValue = 'warning';
            $liveIcon = 'alert';
        }

        $warehouseIds = auth()->user()?->accessibleWarehouseIds();
        $onHand = StockEntry::query()
            ->whereIn('product_id', $componentIds ?: [0])
            ->where('status', 'available')
            ->when($warehouseIds !== null, fn ($query) => $query->whereIn('warehouse_id', $warehouseIds))
            ->selectRaw('product_id, SUM(quantity) as qty')
            ->groupBy('product_id')
            ->pluck('qty', 'product_id');

        $canBuild = null;
        $limiter = null;
        foreach ($items as $item) {
            $needed = (float) $item->quantity;
            $available = (float) ($onHand[(int) $item->component_product_id] ?? 0);
            $builds = (int) floor($available / $needed);
            if ($canBuild === null || $builds < $canBuild) {
                $canBuild = $builds;
                $limiter = $item->component?->name ?? 'a material';
            }
        }

        $standard = (float) ($bom->product?->standard_cost ?? 0);
        if ($standard > 0 && $savedCost !== null && $savedCost > 0) {
            $share = ($savedCost / $standard) * 100;
            $shareNumeric = rtrim(rtrim(number_format($share, 1), '0'), '.').'%';
            $shareCaption = 'Of the BDT '.number_format($standard, 2).' standard cost';
            $shareValue = $share < 50 ? 'warning' : 'neutral';
        } else {
            $shareNumeric = '—';
            $shareCaption = $standard > 0 ? 'Recipe has no material cost yet' : 'No standard cost on this product';
            $shareValue = 'neutral';
        }

        return [
            [
                'label' => 'Material cost / unit',
                'numeric' => $savedCost !== null ? number_format($savedCost, 2) : '—',
                'caption' => 'Saved weighted average',
                'tone' => 'brand',
                'icon' => 'receivables',
            ],
            [
                'label' => 'Live WAC now',
                'numeric' => $liveCost !== null ? number_format($liveCost, 2) : '—',
                'caption' => $liveCaption,
                'tone' => $liveTone,
                'valueTone' => $liveValue,
                'icon' => $liveIcon,
            ],
            [
                'label' => 'Can build',
                'numeric' => $canBuild === null ? '—' : number_format($canBuild),
                'caption' => $limiter ? 'Limited by '.$limiter : 'Add components first',
                'tone' => 'blue',
                'valueTone' => ($canBuild ?? 0) > 0 ? 'neutral' : 'warning',
                'icon' => 'production',
            ],
            [
                'label' => 'Share of standard cost',
                'numeric' => $shareNumeric,
                'caption' => $shareCaption,
                'tone' => 'purple',
                'valueTone' => $shareValue,
                'icon' => 'bills',
            ],
        ];
    }

    protected function syncItems(BillOfMaterial $bom, array $items): void
    {
        $bom->items()->delete();

        foreach ($items as $item) {
            $bom->items()->create($item);
        }
    }

    protected function validateBomItems(int $productId, array $items): void
    {
        $components = Product::whereIn('id', collect($items)->pluck('component_product_id')->all())
            ->get()
            ->keyBy('id');

        foreach ($items as $index => $item) {
            $componentId = (int) $item['component_product_id'];
            $component = $components->get($componentId);

            if ($componentId === $productId) {
                throw ValidationException::withMessages([
                    'items.' . $index . '.component_product_id' => 'A BOM cannot use the finished product itself as a component.',
                ]);
            }

            if (! $component || ! in_array($component->product_type, ['raw', 'service', 'inhouse'], true)) {
                throw ValidationException::withMessages([
                    'items.' . $index . '.component_product_id' => 'BOM components must be active material products.',
                ]);
            }

            if (! $component->is_active) {
                throw ValidationException::withMessages([
                    'items.' . $index . '.component_product_id' => 'Inactive products cannot be used as BOM components.',
                ]);
            }
        }
    }
}
