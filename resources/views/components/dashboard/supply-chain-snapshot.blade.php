@props([
    'tiles' => [],
])

@if(count($tiles) > 0)
    @php
        $icons = [
            'Production today' => 'production',
            'Open QC' => 'alert',
            'Low stock SKUs' => 'alert',
            'Expiring batches' => 'calendar',
        ];
        $tones = [
            'brand' => 'brand',
            'warning' => 'orange',
            'error' => 'error',
            'success' => 'success',
            'neutral' => 'blue',
        ];
        $valueTones = [
            'warning' => 'warning',
            'error' => 'danger',
        ];

        $cards = collect($tiles)->map(function ($tile) use ($icons, $tones, $valueTones) {
            $sourceTone = $tile['tone'] ?? 'neutral';

            return [
                'label' => $tile['label'] ?? '',
                'numeric' => $tile['value'] ?? '0',
                'caption' => $tile['caption'] ?? '',
                'href' => $tile['href'] ?? null,
                'tone' => $tones[$sourceTone] ?? 'blue',
                'icon' => $icons[$tile['label'] ?? ''] ?? 'production',
                'valueTone' => $valueTones[$sourceTone] ?? 'neutral',
            ];
        })->all();
    @endphp

    <section {{ $attributes->merge(['class' => 'dash-insights-section']) }}>
        <x-dashboard.section-header
            title="Supply chain snapshot"
            description="Production, quality, stock, and batch expiry at a glance."
            class="mb-5"
        />

        <x-dashboard.snapshot-kpis :cards="$cards" :show-header="false" />
    </section>
@endif
