@php
    $typeLabels = $typeLabels ?? [
        'asset' => 'Assets',
        'liability' => 'Liabilities',
        'equity' => 'Equity',
        'income' => 'Income',
        'expense' => 'Expenses',
    ];

    $typeIcons = [
        'asset' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.25 12l8.954-8.955a1.126 1.126 0 011.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h7.5"/>',
        'liability' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>',
        'equity' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>',
        'income' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941"/>',
        'expense' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.25 6L9 12.75l4.286-4.286a11.948 11.948 0 014.306 6.43l.776 2.898m0 0l3.182-5.511m-3.182 5.51l-5.511-3.181"/>',
    ];

    $isBalanceView = ($viewMode ?? 'structure') === 'balance';
    $cards = $isBalanceView ? ($typeCards ?? collect()) : ($structureTypeCards ?? collect());
@endphp

<div>
    @if($selectedType)
        <div class="mb-3 flex justify-end">
            <a href="{{ route('admin.accounts.index', array_filter(array_merge($filterQuery ?? [], ['type' => null]))) }}"
               class="text-xs font-medium text-gray-600 underline-offset-2 hover:underline dark:text-gray-300">
                Clear filter
            </a>
        </div>
    @endif

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
        @foreach($typeLabels as $typeKey => $typeLabel)
            @php
                $card = $cards[$typeKey] ?? [];
                $isActive = $selectedType === $typeKey;
                $cardQuery = array_filter(array_merge($filterQuery ?? [], ['type' => $typeKey]));
            @endphp
            <a href="{{ route('admin.accounts.index', $cardQuery) }}"
               class="coa-type-card coa-type-card--{{ $typeKey }} {{ $isActive ? 'is-active' : '' }}">
                <span class="coa-type-card__bar" aria-hidden="true"></span>

                <div class="coa-type-card__top">
                    <span class="coa-type-card__icon" aria-hidden="true">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">{!! $typeIcons[$typeKey] !!}</svg>
                    </span>
                    <span class="coa-type-card__name">{{ $typeLabel }}</span>
                </div>

                @if($isBalanceView)
                    <p class="coa-type-card__value">
                        {{ $currencyCode ?? 'BDT' }} {{ number_format($card['balance'] ?? 0, 0) }}
                    </p>
                    <p class="coa-type-card__meta">
                        {{ ($card['balance_mode'] ?? 'closing') === 'period' ? 'Period total' : 'Closing' }}
                        · {{ $card['active_in_period'] ?? 0 }} active
                    </p>
                @else
                    <p class="coa-type-card__value">{{ $card['count'] ?? 0 }}</p>
                    <p class="coa-type-card__meta">
                        {{ $card['groups'] ?? 0 }} groups · {{ $card['ledgers'] ?? 0 }} ledgers
                    </p>
                @endif
            </a>
        @endforeach
    </div>
</div>
