@extends('layouts.app')

@section('content')
<div class="space-y-6">
    @php
        $statusColors = [
            'planned' => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-400',
            'confirmed' => 'bg-blue-light-100 text-blue-light-700 dark:bg-blue-light-500/20 dark:text-blue-light-400',
            'in_progress' => 'bg-brand-100 text-brand-700 dark:bg-brand-500/20 dark:text-brand-400',
            'completed' => 'bg-success-100 text-success-700 dark:bg-success-500/20 dark:text-success-400',
            'cancelled' => 'bg-error-100 text-error-700 dark:bg-error-500/20 dark:text-error-400',
        ];
        $statusColor = $statusColors[$run->status ?? 'confirmed'] ?? 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-400';
        $qcColors = [
            'pending' => 'bg-orange-100 text-orange-700 dark:bg-orange-500/20 dark:text-orange-400',
            'approved' => 'bg-success-100 text-success-700 dark:bg-success-500/20 dark:text-success-400',
            'partial' => 'bg-blue-light-100 text-blue-light-700 dark:bg-blue-light-500/20 dark:text-blue-light-400',
            'rejected' => 'bg-error-100 text-error-700 dark:bg-error-500/20 dark:text-error-400',
        ];
        $qcColor = $qcColors[$run->qc_status] ?? 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-400';
        $stockLabel = $run->stock_confirmed_at ? 'In stock' : ($run->isQcReadyForStock() ? 'Confirm stock' : 'Not posted');
        $stockTone = $run->stock_confirmed_at ? 'success' : ($run->isQcReadyForStock() ? 'orange' : 'brand');
        $stockCaption = $run->stock_confirmed_at
            ? trim(($run->warehouse->name ?? 'Warehouse').' · '.\Carbon\Carbon::parse($run->stock_confirmed_at)->format('d M Y'))
            : ($run->warehouse->name ?? 'Waiting for the warehouse');
        $finishedUom = $run->product->uom ?? 'units';
        $finishedUomLabel = ((int) $run->quantity === 1 || str_ends_with($finishedUom, 's')) ? $finishedUom : $finishedUom.'s';
        $qcCaption = $run->approver
            ? $run->approver->name.($run->approved_at ? ' · '.\Carbon\Carbon::parse($run->approved_at)->format('d M Y') : '')
            : (in_array($run->qc_status, ['approved', 'partial'], true) ? 'Quality check complete' : 'Waiting for quality check');
    @endphp

    <header class="po-create__page-head !mb-0">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="po-create__page-title">Production order {{ $run->order_number ?? '' }}</h1>
                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $statusColor }}">{{ ucfirst($run->status ?? 'confirmed') }}</span>
                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $qcColor }}">QC {{ ucfirst($run->qc_status ?: 'pending') }}</span>
            </div>
            <p class="po-create__page-desc">
                {{ $run->product->name ?? 'Product' }}
                @if($run->product?->sku)
                    · {{ $run->product->sku }}
                @endif
                · Batch {{ $run->batch->batch_code ?? '—' }}
            </p>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                Created {{ \Carbon\Carbon::parse($run->created_at)->format('d M Y, H:i') }}
                · Updated {{ \Carbon\Carbon::parse($run->updated_at)->diffForHumans() }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.documents.preview', ['type' => 'production-order', 'id' => $run->id]) }}" target="_blank" rel="noopener" class="erp-btn-secondary">Print</a>
            <a href="{{ route('admin.production.edit', $run) }}" class="erp-btn-secondary">Edit</a>
            <a href="{{ $run->repeatCreateUrl() }}" class="erp-btn-primary">Run again</a>
            <x-admin.action-menu label="More">
                <x-admin.action-menu-item :href="route('admin.documents.pdf', ['type' => 'production-order', 'id' => $run->id])">Download PDF</x-admin.action-menu-item>
                @if($run->stock_confirmed_at && isset($stockEntry) && $stockEntry)
                    <x-admin.action-menu-item :href="route('admin.stock.writeoff', [
                        'entry_id' => $stockEntry->id,
                        'warehouse_id' => $stockEntry->warehouse_id,
                        'product_id' => $stockEntry->product_id,
                        'batch_id' => $stockEntry->batch_id,
                        'reason' => 'production-loss',
                    ])">Write off stock</x-admin.action-menu-item>
                @endif
                <form action="{{ route('admin.production.destroy', $run) }}" method="POST" onsubmit="return confirm('Delete production run {{ $run->order_number ?? '#' }}? This action cannot be undone.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="flex w-full items-center gap-2 px-3 py-2 text-left text-sm text-error-600 transition hover:bg-error-50 dark:text-error-400 dark:hover:bg-error-500/10">Delete</button>
                </form>
            </x-admin.action-menu>
        </div>
    </header>

    <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-sm dark:border-gray-800 dark:bg-gray-900 sm:p-6">
        <x-admin.order-workflow
            type="manufacturing"
            :step="$run->manufacturingWorkflowStep()"
            :in-progress="$run->manufacturingWorkflowInProgress()"
            variant="procurement"
            label="Manufacturing process"
        />
        @if($run->batch)
            <p class="mt-4 text-sm text-gray-600 dark:text-gray-400">
                Batch lot:
                <a href="{{ route('admin.batches.show', $run->batch) }}" class="font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-400">{{ $run->batch->batch_code }}</a>
                @if($run->batch->expiry_date)
                    · expires {{ $run->batch->expiry_date->format('d M Y') }}
                @endif
            </p>
        @endif
    </section>

    @if(! empty($materialShortage))
        <div class="rounded-2xl border border-error-200 bg-error-50 px-5 py-4 text-sm text-error-800 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-100">
            <p class="font-semibold">This quantity cannot be posted to the warehouse</p>
            <p class="mt-1">{{ $materialShortage }} The materials are checked when a run is saved. This order was already recorded above that limit, so warehouse confirmation will not receive the finished goods.</p>
        </div>
    @endif

    <x-dashboard.snapshot-kpis
        :show-header="false"
        :cards="[
            ['label' => 'Quantity', 'numeric' => number_format($run->quantity), 'caption' => $finishedUomLabel.' · '.($run->warehouse->name ?? 'No warehouse'), 'tone' => 'brand', 'icon' => 'production'],
            ['label' => 'Line', 'numeric' => $run->line ?: '—', 'caption' => ($run->shift ?: 'No shift').($run->supervisor ? ' · '.$run->supervisor->name : ''), 'tone' => 'blue', 'icon' => 'orders'],
            ['label' => 'QC', 'numeric' => ucfirst($run->qc_status ?: 'pending'), 'caption' => $qcCaption, 'tone' => $run->qc_status === 'approved' ? 'success' : ($run->qc_status === 'rejected' ? 'error' : 'orange'), 'valueTone' => $run->qc_status === 'rejected' ? 'danger' : ($run->qc_status === 'pending' || ! $run->qc_status ? 'warning' : 'neutral'), 'icon' => 'check'],
            ['label' => 'Stock', 'numeric' => $stockLabel, 'caption' => $stockCaption, 'tone' => $stockTone, 'valueTone' => $run->stock_confirmed_at ? 'neutral' : 'warning', 'icon' => 'delivery'],
        ]"
    />

    @php
        $canReviewQc = auth()->user()?->hasAnyRole(['admin', 'super_admin', 'qc_officer']) && ! $run->stock_confirmed_at;
    @endphp

    @if($canReviewQc)
        <div class="rounded-2xl border border-orange-200 bg-orange-50/60 shadow-theme-sm dark:border-orange-500/30 dark:bg-orange-500/10">
            <div class="border-b border-orange-200/80 px-6 py-4 dark:border-orange-500/20">
                <h3 class="text-lg font-medium text-gray-900 dark:text-white">QC batch review</h3>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                    Record how many units passed inspection and what to do with rejected stock before warehouse confirmation.
                </p>
            </div>
            @php $qcDecisions = \App\Models\ManufacturingMasterOption::qcDecisions(); @endphp
            <form action="{{ route('admin.production.qc-review', $run) }}" method="POST" class="space-y-4 p-6" x-data="{ decision: '{{ old('qc_decision', $qcDecisions->first()->code ?? 'approve_all') }}' }">
                @csrf
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Planned output</p>
                        <p class="mt-1 text-2xl font-semibold text-gray-900 dark:text-white">{{ number_format($run->quantity, 0) }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Current QC result</p>
                        <p class="mt-1 text-sm text-gray-800 dark:text-gray-200">
                            Passed: {{ number_format($run->qc_passed_quantity ?? ($run->qc_status === 'approved' ? $run->quantity : 0), 0) }}
                            · Rejected: {{ number_format($run->qc_rejected_quantity ?? 0, 0) }}
                        </p>
                    </div>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">QC decision</label>
                    <select name="qc_decision" x-model="decision" class="erp-input w-full">
                        @foreach($qcDecisions as $decision)
                            <option value="{{ $decision->code }}">{{ $decision->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid gap-4 md:grid-cols-2" x-show="decision === 'partial'" x-cloak>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">Passed quantity</label>
                        <input type="number" name="qc_passed_quantity" min="0" max="{{ (int) $run->quantity }}" value="{{ old('qc_passed_quantity') }}" class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">Rejected quantity</label>
                        <input type="number" name="qc_rejected_quantity" min="0" max="{{ (int) $run->quantity }}" value="{{ old('qc_rejected_quantity') }}" class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">Rejected disposition</label>
                        <select name="rejected_disposition" class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            <option value="scrap">Scrap / destroy</option>
                            <option value="rework">Send to rework</option>
                            <option value="hold">Hold for investigation</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">QC notes</label>
                    <textarea name="qc_notes" rows="3" class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white" placeholder="Example: 150 cartons failed label alignment check.">{{ old('qc_notes', $run->qc_notes) }}</textarea>
                </div>

                <div class="flex flex-wrap gap-3">
                    <button type="submit" class="inline-flex items-center rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-600">
                        Save QC review
                    </button>
                    @if($run->isQcReadyForStock() && ! $run->stock_confirmed_at)
                        <span class="inline-flex items-center rounded-full bg-success-100 px-3 py-1 text-xs font-medium text-success-700 dark:bg-success-500/20 dark:text-success-400">
                            {{ number_format($run->sellableQuantity(), 0) }} units ready for stock confirmation
                        </span>
                    @endif
                </div>
            </form>
        </div>
    @endif

    @if($bom && $bom->items->isNotEmpty())
        <section class="flex flex-col gap-5">
            @if(! is_null($estimatedUnitCost))
                <x-dashboard.snapshot-kpis
                    :show-header="false"
                    :cards="[
                        ['label' => 'Material cost / unit', 'numeric' => number_format($estimatedUnitCost, 2), 'caption' => 'BDT for 1 '.($run->product->uom ?? 'unit'), 'tone' => 'brand', 'icon' => 'receivables'],
                        ['label' => 'Material cost / run', 'numeric' => number_format($estimatedTotalCost ?? 0, 2), 'caption' => 'BDT for this order', 'tone' => 'purple', 'icon' => 'bills'],
                    ]"
                />
            @endif
            <div class="overflow-visible rounded-2xl border border-gray-200 bg-white shadow-theme-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                    <h2 class="inline-flex items-center gap-2 text-lg font-medium text-gray-900 dark:text-white">
                        Components
                        <x-admin.help-tip label="What is WAC?">
                            Unit cost (WAC) is the weighted average cost from stock when this recipe was last saved.
                            Blank means that material had no stock average and no standard cost. Line cost is the unit cost times the quantity for one finished unit.
                        </x-admin.help-tip>
                    </h2>
                    <a href="{{ route('admin.boms.show', $bom) }}" class="erp-btn-secondary !px-3 !py-1.5 !text-xs">Open recipe</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 dark:bg-gray-800/50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Material</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">SKU</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Qty per unit</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Unit cost (WAC)</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300">Line cost</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                            @foreach($bom->items as $item)
                                @php
                                    $lineCost = ! is_null($item->unit_cost) ? (float) $item->unit_cost * (float) $item->quantity : null;
                                @endphp
                                <tr>
                                    <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-white">{{ $item->component?->name ?? '—' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-400">{{ $item->component?->sku ?? '—' }}</td>
                                    <td class="px-4 py-3 text-right text-sm text-gray-900 dark:text-white">
                                        {{ rtrim(rtrim(number_format($item->quantity, 4), '0'), '.') }} {{ $item->unit }}
                                    </td>
                                    <td class="px-4 py-3 text-right text-sm text-gray-900 dark:text-white">
                                        {{ ! is_null($item->unit_cost) ? 'BDT ' . number_format($item->unit_cost, 2) : '—' }}
                                    </td>
                                    <td class="px-4 py-3 text-right text-sm text-gray-900 dark:text-white">
                                        {{ ! is_null($lineCost) ? 'BDT ' . number_format($lineCost, 2) : '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endif

    @if($run->materialIssues->isNotEmpty())
        <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                <h3 class="text-lg font-medium text-gray-900 dark:text-white">Material Issue Log</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">Trace of raw material consumption captured during stock confirmation.</p>
            </div>
            <div class="p-6 space-y-5">
                @foreach($run->materialIssues as $issue)
                    <div class="rounded-xl border border-gray-200 dark:border-gray-800">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-4 py-3 dark:border-gray-800">
                            <div class="text-sm text-gray-700 dark:text-gray-300">
                                Issued at {{ optional($issue->issued_at)->format('d M Y H:i') }}
                                @if($issue->issuer)
                                    by {{ $issue->issuer->name }}
                                @endif
                            </div>
                            <div class="text-xs text-gray-500 dark:text-gray-400">{{ $issue->items->count() }} lines</div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
                                <thead>
                                    <tr class="text-left text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                        <th class="px-4 py-2">Component</th>
                                        <th class="px-4 py-2">Batch</th>
                                        <th class="px-4 py-2 text-right">Qty</th>
                                        <th class="px-4 py-2 text-right">Unit Cost</th>
                                        <th class="px-4 py-2 text-right">Line Total</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                    @foreach($issue->items as $item)
                                        <tr>
                                            <td class="px-4 py-2 text-sm text-gray-800 dark:text-gray-200">{{ $item->component->name ?? '—' }}</td>
                                            <td class="px-4 py-2 text-sm text-gray-700 dark:text-gray-300">{{ $item->batch->batch_code ?? '—' }}</td>
                                            <td class="px-4 py-2 text-right text-sm text-gray-700 dark:text-gray-300">{{ number_format($item->quantity, 4) }}</td>
                                            <td class="px-4 py-2 text-right text-sm text-gray-700 dark:text-gray-300">{{ $item->unit_cost !== null ? number_format($item->unit_cost, 4) : '—' }}</td>
                                            <td class="px-4 py-2 text-right text-sm font-medium text-gray-900 dark:text-white">{{ $item->line_total !== null ? number_format($item->line_total, 2) : '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if(filled($run->notes) || filled($run->materials_reserved))
        <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-sm dark:border-gray-800 dark:bg-gray-900 sm:p-6">
            <h2 class="text-lg font-medium text-gray-900 dark:text-white">Notes</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                @if(filled($run->notes))
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Run notes</p>
                        <p class="mt-2 text-sm leading-6 text-gray-800 dark:text-gray-100">{{ $run->notes }}</p>
                    </div>
                @endif
                @if(filled($run->materials_reserved))
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Materials reserved</p>
                        <p class="mt-2 text-sm leading-6 text-gray-800 dark:text-gray-100">{{ $run->materials_reserved }}</p>
                    </div>
                @endif
            </div>
        </section>
    @endif
</div>

@push('styles')
<style media="print">
    @page {
        size: A4;
        margin: 1.5cm;
    }
    body {
        background: white;
        color: black;
    }
    .no-print, .sidebar, .header-alert, .header-user, footer, 
    button, .flex.items-center.gap-3 a:not(.print\\:block) {
        display: none !important;
    }
    .print-only {
        display: block !important;
    }
    .rounded-2xl, .rounded-xl, .rounded-lg {
        border: 1px solid #e5e7eb !important;
        box-shadow: none !important;
    }
    .bg-white, .bg-gray-50, .bg-gray-100 {
        background: white !important;
    }
    .dark\:bg-gray-900, .dark\:bg-gray-800 {
        background: white !important;
    }
    .text-gray-900, .text-gray-700, .text-gray-600 {
        color: black !important;
    }
    .border-gray-200, .border-gray-300 {
        border-color: #e5e7eb !important;
    }
</style>
@endpush
@endsection
