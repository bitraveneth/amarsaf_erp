@props([
    'treasury' => [],
])

@php
    $collections = (float) ($treasury['collections'] ?? 0);
    $rate = (float) ($treasury['collection_rate'] ?? 0);
    $outstandingAr = (float) ($treasury['outstanding_ar'] ?? 0);
    $outstandingAp = (float) ($treasury['outstanding_ap'] ?? 0);
    $billsDueWeek = (int) ($treasury['bills_due_week'] ?? 0);
    $netPosition = (float) ($treasury['net_position'] ?? 0);

    $cards = [
        [
            'label' => 'MTD collections',
            'numeric' => number_format($collections, 0),
            'currency' => true,
            'caption' => number_format($rate, 1).'% of invoiced sales collected',
            'href' => route('admin.finance.index'),
            'tone' => 'success',
            'icon' => 'revenue',
            'valueTone' => 'neutral',
        ],
        [
            'label' => 'Outstanding receivables',
            'numeric' => number_format($outstandingAr, 0),
            'currency' => true,
            'caption' => 'Open customer balances',
            'href' => route('admin.reports.ar-aging'),
            'tone' => 'orange',
            'icon' => 'receivables',
            'valueTone' => $outstandingAr > 0 ? 'warning' : 'neutral',
        ],
        [
            'label' => 'Outstanding payables',
            'numeric' => number_format($outstandingAp, 0),
            'currency' => true,
            'caption' => number_format($billsDueWeek).' bill(s) due within 7 days',
            'href' => route('admin.reports.ap-aging'),
            'tone' => 'error',
            'icon' => 'bills',
            'valueTone' => $outstandingAp > 0 ? 'danger' : 'neutral',
        ],
        [
            'label' => 'Net position',
            'numeric' => number_format($netPosition, 0),
            'currency' => true,
            'caption' => 'Receivables minus open supplier bills',
            'href' => route('admin.accounting.dashboard'),
            'tone' => 'purple',
            'icon' => 'revenue',
            'valueTone' => $netPosition < 0 ? 'danger' : 'brand',
        ],
    ];
@endphp

<section {{ $attributes->merge(['class' => 'dash-insights-section']) }}>
    <x-dashboard.section-header
        title="Cash & payables"
        description="Collections, receivables, supplier bills, and net working capital."
        class="mb-5"
    />

    <x-dashboard.snapshot-kpis :cards="$cards" :show-header="false" />
</section>
