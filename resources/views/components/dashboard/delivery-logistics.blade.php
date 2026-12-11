@props([
    'delivery' => [],
])

@php
    $dueToday = (int) ($delivery['orders_due_today'] ?? 0);
    $dueWeek = (int) ($delivery['orders_due_week'] ?? 0);
    $inTransit = (int) ($delivery['in_transit'] ?? 0);
    $podRate = (float) ($delivery['pod_rate'] ?? 0);

    $cards = [
        [
            'label' => 'Due today',
            'numeric' => number_format($dueToday),
            'caption' => 'Sales orders scheduled today',
            'href' => route('admin.orders.index', ['type' => 'sales']),
            'tone' => 'brand',
            'icon' => 'orders',
            'valueTone' => 'neutral',
        ],
        [
            'label' => 'Due this week',
            'numeric' => number_format($dueWeek),
            'caption' => 'Next 7 days of deliveries',
            'href' => route('admin.orders.index', ['type' => 'sales']),
            'tone' => 'blue',
            'icon' => 'calendar',
            'valueTone' => 'neutral',
        ],
        [
            'label' => 'In transit',
            'numeric' => number_format($inTransit),
            'caption' => 'Active delivery runs',
            'href' => route('admin.deliveries.index'),
            'tone' => 'orange',
            'icon' => 'delivery',
            'valueTone' => $inTransit > 0 ? 'warning' : 'neutral',
        ],
        [
            'label' => 'POD rate (7d)',
            'numeric' => number_format($podRate, 1).'%',
            'caption' => 'Delivered with proof of delivery',
            'href' => route('admin.reports.delivery-performance'),
            'tone' => 'success',
            'icon' => 'check',
            'valueTone' => 'neutral',
        ],
    ];
@endphp

<section {{ $attributes->merge(['class' => 'dash-insights-section']) }}>
    <x-dashboard.section-header
        title="Delivery & logistics"
        description="Orders due, in-transit deliveries, and POD completion this week."
        class="mb-5"
    >
        <x-slot:actions>
            <a href="{{ route('admin.deliveries.index') }}" class="erp-btn-secondary !px-3 !py-1.5 !text-xs">Deliveries</a>
        </x-slot:actions>
    </x-dashboard.section-header>

    <x-dashboard.snapshot-kpis :cards="$cards" :show-header="false" />
</section>
