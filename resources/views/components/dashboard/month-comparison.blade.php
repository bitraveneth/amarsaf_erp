@props([
    'items' => [],
    'currencyCode' => 'BDT',
])

@php
    $iconFor = [
        'Revenue' => ['icon' => 'revenue', 'tone' => 'purple'],
        'Sales orders' => ['icon' => 'orders', 'tone' => 'brand'],
        'Production qty' => ['icon' => 'production', 'tone' => 'amber'],
    ];

    $cards = [];
    foreach ($items as $item) {
        $label = $item['label'] ?? 'Metric';
        $meta = $iconFor[$label] ?? ['icon' => 'alert', 'tone' => 'blue'];
        $direction = $item['direction'] ?? 'flat';
        $delta = $item['delta'] ?? 0;
        $caption = match ($direction) {
            'up' => '↑ +'.number_format(abs((float) $delta), 1).'% vs last month',
            'down' => '↓ '.number_format((float) $delta, 1).'% vs last month',
            default => 'Flat vs last month',
        };

        $cards[] = [
            'label' => $label,
            'numeric' => number_format((float) ($item['current'] ?? 0), 0),
            'caption' => $caption,
            'tone' => $meta['tone'],
            'icon' => $meta['icon'],
            'valueTone' => $direction === 'down' ? 'danger' : ($direction === 'up' ? 'brand' : 'neutral'),
        ] + (! empty($item['is_currency']) ? ['currency' => true] : []);
    }
@endphp

@if(count($cards) > 0)
    <section {{ $attributes->merge(['class' => 'dash-insights-section']) }}>
        <x-dashboard.section-header
            title="Month over month"
            description="How this month compares to last month."
            class="mb-4"
        />

        <x-dashboard.snapshot-kpis :cards="$cards" :show-header="false" />
    </section>
@endif
