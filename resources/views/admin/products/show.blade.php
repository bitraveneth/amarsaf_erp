@extends('layouts.app')

@section('content')
@php
    use App\Support\ProductUnits;

    $currency = config('app.currency', 'BDT');
    $imageUrl = filled($product->image_path) ? asset('storage/'.$product->image_path) : null;
    $volumeLabel = $product->size
        ?: ($product->volume_ml
            ? (((float) $product->volume_ml >= 1000 && fmod((float) $product->volume_ml, 1000.0) === 0.0)
                ? ((int) ((float) $product->volume_ml / 1000) . 'L')
                : ((int) $product->volume_ml . 'ml'))
            : null);
    $tradeSet = $product->hasPricingSet();
    $mrpSet = $product->mrp !== null && (float) $product->mrp > 0;
    $discount = ($mrpSet && $tradeSet)
        ? round((((float) $product->mrp - (float) $product->base_price) / (float) $product->mrp) * 100, 1)
        : null;
@endphp

<div class="dash-page space-y-5">
    @if(session('status'))
        <div class="rounded-xl border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-800 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-300">
            {{ session('status') }}
        </div>
    @endif

    {{-- Hero --}}
    @php
        $metaBits = array_values(array_filter([
            $volumeLabel,
            $product->packagingLabel(),
            $product->uom ? ProductUnits::label($product->uom) : null,
        ]));
    @endphp
    <section class="overflow-hidden rounded-3xl border border-gray-200 bg-white shadow-theme-sm dark:border-gray-800 dark:bg-gray-900">
        <div @class([
            'grid',
            'lg:grid-cols-[minmax(0,220px)_minmax(0,1fr)]' => (bool) $imageUrl,
        ])>
            @if($imageUrl)
                <div class="relative min-h-[200px] bg-gray-50 dark:bg-gray-950 lg:min-h-full">
                    <img src="{{ $imageUrl }}" alt="{{ $product->name }}" class="absolute inset-0 size-full object-cover">
                </div>
            @endif

            <div class="flex flex-col justify-between gap-6 p-5 sm:p-7">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="font-mono text-xs font-semibold uppercase tracking-wider text-brand-600 dark:text-brand-400">{{ $product->sku }}</p>
                        @if($product->isCatalogReady())
                            <span class="inline-flex rounded-full bg-success-50 px-2 py-0.5 text-xs font-medium text-success-600 dark:bg-success-500/15 dark:text-success-400">Ready</span>
                        @elseif($product->is_active)
                            <span class="inline-flex rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">Incomplete</span>
                        @else
                            <span class="inline-flex rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-500 dark:bg-gray-800 dark:text-gray-400">Inactive</span>
                        @endif
                    </div>
                    <h1 class="mt-2 text-2xl font-semibold tracking-tight text-gray-900 dark:text-white sm:text-3xl">{{ $product->name }}</h1>
                    @if($metaBits !== [])
                        <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">{{ implode(' · ', $metaBits) }}</p>
                    @endif
                    @if(filled($product->description))
                        <p class="mt-3 max-w-2xl text-sm leading-relaxed text-gray-600 dark:text-gray-300">{{ $product->description }}</p>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.products.edit', $product) }}" class="erp-btn-primary">Edit product</a>
                    <a href="{{ route('admin.products.prices.show', $product) }}" class="erp-btn-secondary">Price & agents</a>
                    <a href="{{ route('admin.products.index') }}" class="erp-btn-secondary">Back</a>
                    <span class="mx-1 hidden h-5 w-px bg-gray-200 sm:inline-block dark:bg-gray-700" aria-hidden="true"></span>
                    <x-admin.action-delete
                        :action="route('admin.products.destroy', $product)"
                        confirm="Delete this product?"
                        class="erp-btn-secondary !border-transparent !bg-transparent !text-error-600 !shadow-none hover:!bg-error-50 hover:!text-error-700 dark:!text-error-400 dark:hover:!bg-error-500/10"
                    />
                </div>
            </div>
        </div>
    </section>

    @include('admin.products.partials.catalog_readiness', ['product' => $product])

    {{-- Pricing strip --}}
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-brand-200 bg-gradient-to-br from-brand-50 to-white p-5 dark:border-brand-500/25 dark:from-brand-500/10 dark:to-gray-900">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-700 dark:text-brand-300">MRP</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-gray-900 dark:text-white">
                @if($mrpSet)
                    {{ $currency }} {{ number_format($product->mrp, 2) }}
                @else
                    <span class="text-lg text-amber-600 dark:text-amber-400">Not set</span>
                @endif
            </p>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Label / max retail</p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Trade price</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-gray-900 dark:text-white">
                @if($tradeSet)
                    {{ $currency }} {{ number_format($product->base_price, 2) }}
                @else
                    <span class="text-lg text-amber-600 dark:text-amber-400">Not set</span>
                @endif
            </p>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Default on sales orders</p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Off MRP</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-gray-900 dark:text-white">
                {{ $discount !== null ? $discount.'%' : '—' }}
            </p>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Trade discount</p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Std cost</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-gray-900 dark:text-white">
                {{ $currency }} {{ number_format($product->standard_cost ?? 0, 2) }}
            </p>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">From product master</p>
        </div>
    </section>

    <div class="grid gap-5 xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
        {{-- Specs --}}
        <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="border-b border-gray-100 px-5 py-4 dark:border-gray-800 sm:px-6">
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Master data</h2>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Pack specs and compliance fields</p>
            </div>
            <dl class="grid gap-x-6 gap-y-5 p-5 sm:grid-cols-2 sm:p-6">
                @foreach([
                    ['Volume', $volumeLabel ?: '—'],
                    ['Packaging', $product->packagingLabel() ?? '—'],
                    ['UOM', $product->uom ? ProductUnits::label($product->uom) : '—'],
                    ['Barcode', filled($product->barcode) ? $product->barcode : '—', true],
                    ['Shelf life', $product->shelf_life_months ? $product->shelf_life_months.' mo' : '—'],
                    ['VAT', $product->taxClass ? $product->taxClass->name.' ('.$product->taxClass->rate.'%)' : 'Not applicable'],
                    ['Status', $product->is_active ? 'Active' : 'Inactive'],
                ] as $row)
                    @php
                        [$label, $value] = $row;
                        $mono = $row[2] ?? false;
                    @endphp
                    <div>
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ $label }}</dt>
                        <dd class="mt-1 text-sm text-gray-900 dark:text-white {{ $mono ? 'font-mono' : '' }}">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        {{-- BOM --}}
        @if(in_array($product->product_type, [null, 'finished'], true))
            <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="border-b border-gray-100 px-5 py-4 dark:border-gray-800 sm:px-6">
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Manufacturing recipe</h2>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">BOM used when this SKU is produced</p>
                </div>
                <div class="p-5 sm:p-6">
                    @if($activeBom)
                        <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $activeBom->displayName() }}</p>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            {{ $activeBom->recipeCode() }} · {{ $activeBom->items_count }} {{ Str::plural('component', $activeBom->items_count) }}
                        </p>
                        <div class="mt-4 flex flex-wrap gap-2">
                            <a href="{{ route('admin.boms.show', $activeBom) }}" class="erp-btn-secondary !py-1.5 !text-xs">View recipe</a>
                            <a href="{{ route('admin.boms.edit', $activeBom) }}" class="erp-btn-secondary !py-1.5 !text-xs">Edit</a>
                            <a href="{{ route('admin.production.create') }}?product_id={{ $product->id }}" class="erp-btn-primary !py-1.5 !text-xs">New run</a>
                        </div>
                    @else
                        <div class="rounded-xl border border-dashed border-gray-200 bg-gray-50/70 px-4 py-5 dark:border-gray-700 dark:bg-gray-800/40">
                            <p class="text-sm font-medium text-gray-800 dark:text-gray-200">No recipe yet</p>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Add a BOM so production can deduct materials automatically.
                            </p>
                            <a href="{{ route('admin.boms.create', ['product_id' => $product->id]) }}"
                               class="erp-btn-secondary mt-4 inline-flex !py-1.5 !text-xs">
                                Create recipe
                            </a>
                        </div>
                    @endif
                </div>
            </section>
        @endif
    </div>

    @if($product->mineral_source || $product->ph || $product->tds || $product->certifications)
        <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
            <div class="border-b border-gray-100 px-5 py-3 dark:border-gray-800 sm:px-6">
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Water composition</h2>
            </div>
            <dl class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-4 sm:p-6">
                @foreach([
                    ['Mineral source', $product->mineral_source ?? '—'],
                    ['pH', $product->ph ?? '—'],
                    ['TDS', $product->tds ?? '—'],
                    ['Certifications', $product->certifications ?? '—'],
                ] as [$label, $value])
                    <div>
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ $label }}</dt>
                        <dd class="mt-1 text-sm text-gray-800 dark:text-gray-200">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endif

    @if($product->batches->isNotEmpty())
        <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
            <div class="border-b border-gray-100 px-5 py-3 dark:border-gray-800 sm:px-6">
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Batches</h2>
            </div>
            <div class="overflow-x-auto custom-scrollbar">
                <table class="w-full min-w-[640px]">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/50 text-left dark:border-gray-800 dark:bg-gray-800/30">
                            <th class="px-5 py-2.5 text-xs font-semibold uppercase tracking-wider text-gray-500 sm:px-6">Batch</th>
                            <th class="px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-gray-500">Production</th>
                            <th class="px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-gray-500">Expiry</th>
                            <th class="px-5 py-2.5 text-xs font-semibold uppercase tracking-wider text-gray-500 sm:px-6">QC</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach($product->batches as $batch)
                            <tr>
                                <td class="px-5 py-3 text-sm text-gray-800 dark:text-gray-200 sm:px-6">{{ $batch->batch_code }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ $batch->production_date ?? '—' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ $batch->expiry_date ?? '—' }}</td>
                                <td class="px-5 py-3 text-sm text-gray-700 dark:text-gray-300 sm:px-6">{{ ucfirst($batch->qc_status) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</div>
@endsection
