@props([
    'commission' => [],
])

@php
    $belowTarget = $commission['below_target'] ?? [];
    $pendingSettlements = (int) ($commission['pending_settlements'] ?? 0);
    $pendingCommissionTotal = (float) ($commission['pending_commission_total'] ?? 0);

    $settlementCards = [
        [
            'label' => 'Pending settlements',
            'numeric' => number_format($pendingSettlements),
            'caption' => 'Open or approved payouts waiting for payment',
            'href' => route('admin.settlements.index'),
            'tone' => $pendingSettlements > 0 ? 'orange' : 'success',
            'icon' => 'bills',
            'valueTone' => $pendingSettlements > 0 ? 'warning' : 'neutral',
        ],
        [
            'label' => 'Commission to pay',
            'numeric' => number_format($pendingCommissionTotal, 0),
            'currency' => true,
            'caption' => 'Total still waiting to be paid',
            'href' => route('admin.settlements.index'),
            'tone' => $pendingCommissionTotal > 0 ? 'purple' : 'success',
            'icon' => 'revenue',
            'valueTone' => $pendingCommissionTotal > 0 ? 'brand' : 'neutral',
        ],
    ];
@endphp

<section {{ $attributes->merge(['class' => 'dash-insights-section']) }}>
    <x-dashboard.section-header
        title="Commission & targets"
        description="Agents behind pace and open commission settlements."
        class="mb-5"
    >
        <x-slot:actions>
            <a href="{{ route('admin.settlements.index') }}" class="erp-btn-secondary !px-3 !py-1.5 !text-xs">Settlements</a>
        </x-slot:actions>
    </x-dashboard.section-header>

    <div class="dash-activity-grid dash-activity-grid--pair">
        <div class="dash-performance-widget h-full">
            <div class="dash-performance-widget-header">
                <div>
                    <h3 class="dash-performance-widget-title">Below 50% of target</h3>
                    <p class="dash-performance-widget-desc !mt-0">Agents who need a sales push this month</p>
                </div>
            </div>
            <div class="dash-performance-widget-body">
                @if(count($belowTarget) > 0)
                    <ul class="erp-dash-rank__list">
                        @foreach($belowTarget as $index => $item)
                            <li class="erp-dash-rank__item">
                                <span class="erp-dash-rank__index">{{ $index + 1 }}</span>
                                <div class="erp-dash-rank__content">
                                    <a href="{{ $item['href'] ?? '#' }}" class="erp-dash-rank__label erp-link">{{ $item['label'] }}</a>
                                    @if(! empty($item['meta']))
                                        <span class="erp-dash-rank__meta">{{ $item['meta'] }}</span>
                                    @endif
                                </div>
                                <span class="erp-dash-rank__value">{{ number_format((float) ($item['value'] ?? 0), 1) }}%</span>
                            </li>
                        @endforeach
                    </ul>
                @elseif((int) ($commission['agent_target_count'] ?? 0) === 0)
                    <p class="text-sm text-gray-500 dark:text-gray-400">No agent sales targets are set for this month.</p>
                    <a href="{{ route('admin.sales-targets.index') }}" class="mt-3 inline-flex text-xs font-medium text-brand-600 dark:text-brand-300">Set sales targets</a>
                @else
                    <p class="text-sm text-gray-500 dark:text-gray-400">All targeted agents are at or above 50% this month.</p>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 content-start gap-4">
            @foreach($settlementCards as $card)
                <x-dashboard.snapshot-kpis :cards="[$card]" :show-header="false" />
            @endforeach
        </div>
    </div>
</section>
