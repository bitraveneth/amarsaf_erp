@php
    $statement = $incomeStatement ?? [];
    $rows = $statement['rows'] ?? [];
    $hasComparison = ! empty($statement['hasComparison']);
    $plConfig = [
        'sectionKeys' => ['revenue', 'cogs', 'opex'],
        'groupCodes' => $statement['groupCodes'] ?? [],
        'defaultExpanded' => $statement['defaultExpandedGroups'] ?? [],
    ];
    $typeMeta = [
        'revenue' => ['label' => 'Income', 'tone' => 'income'],
        'cogs' => ['label' => 'COGS', 'tone' => 'expense'],
        'opex' => ['label' => 'Expense', 'tone' => 'expense'],
    ];
@endphp

<div
    class="pl-tree {{ $hasComparison ? 'pl-tree--compare' : '' }}"
    x-data="plStatement(@js($plConfig))"
>
    @php
        $compareModeActive = $compareMode ?? 'prior';
        $compareQuery = collect($queryParams ?? [])
            ->reject(fn ($value, $key) => $key === 'compare' || $value === null || $value === '')
            ->all();
    @endphp
    <div class="pl-tree__print-meta" aria-hidden="true">
        <p class="pl-tree__print-entity">Income statement</p>
        <p class="pl-tree__print-period">{{ $periodLabel ?? '' }} · {{ $currencyCode ?? 'BDT' }}</p>
    </div>

    <div class="pl-tree__header">
        <div class="pl-tree__heading">
            <h2 class="pl-tree__title">Line items</h2>
            <p class="pl-tree__subtitle">{{ $periodLabel ?? '' }} · {{ $currencyCode ?? 'BDT' }}</p>
        </div>
        <div class="pl-tree__header-actions print:hidden">
            <div class="pl-tree__controls" role="group" aria-label="Compare column">
                <a
                    href="{{ route('admin.reports.pl', array_merge($compareQuery, ['compare' => 'prior'])) }}"
                    class="pl-tree__ctrl {{ $compareModeActive === 'prior' ? 'is-active' : '' }}"
                >Prior period</a>
                <a
                    href="{{ route('admin.reports.pl', array_merge($compareQuery, ['compare' => 'yoy'])) }}"
                    class="pl-tree__ctrl {{ $compareModeActive === 'yoy' ? 'is-active' : '' }}"
                >Last year</a>
            </div>
            <div class="pl-tree__controls" role="group" aria-label="Tree controls">
                <button type="button" class="pl-tree__ctrl" @click="expandAll()">Expand all</button>
                <button type="button" class="pl-tree__ctrl" @click="collapseAll()">Collapse all</button>
            </div>
        </div>
    </div>

    <div class="pl-tree__cols {{ $hasComparison ? 'has-compare' : '' }}" aria-hidden="true">
        <span>Code</span>
        <span>Line item</span>
        <span>Type</span>
        <span class="is-right is-amount">Amount</span>
        @if($hasComparison)
            <span class="is-right is-prior">Prior</span>
        @endif
        <span
            class="is-right is-pct"
            title="This line as a percentage of total income for the selected period"
        >%</span>
    </div>

    <div class="pl-tree__body">
        @foreach($rows as $row)
            @php
                $type = $row['type'] ?? '';
                $sectionKey = $row['section_key'] ?? '';
                $groupCode = $row['group_code'] ?? '';
                $milestoneKey = $row['milestone_key'] ?? '';
                $isFinal = $milestoneKey === 'net';
                $tone = $typeMeta[$sectionKey]['tone'] ?? ($type === 'milestone' ? 'result' : 'income');
                $typeLabel = $typeMeta[$sectionKey]['label'] ?? ($type === 'milestone' ? 'Result' : '—');
                if ($type === 'milestone') {
                    $tone = (($row['tone'] ?? 'positive') === 'negative') ? 'loss' : 'result';
                    $typeLabel = 'Result';
                }
                $indent = match ($type) {
                    'group' => 1,
                    'account' => max(2, (int) ($row['indent'] ?? 2)),
                    default => 0,
                };
                $indentPx = $indent * 16;
                $isZero = abs((float) ($row['amount'] ?? 0)) < 0.01;
            @endphp

            @if($type === 'section')
                <div class="pl-tree__row pl-tree__row--section pl-tree__row--{{ $tone }} is-group">
                    <div class="pl-tree__cell pl-tree__cell--code" style="padding-left: {{ $indentPx }}px">
                        <button
                            type="button"
                            class="pl-tree__toggle"
                            @click="toggleSection(@js($sectionKey))"
                            :aria-expanded="isSectionOpen(@js($sectionKey))"
                            title="Expand or collapse"
                        >
                            <svg class="h-3.5 w-3.5 transition-transform" :class="isSectionOpen(@js($sectionKey)) && 'rotate-90'" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </button>
                        @if(! empty($row['code']))
                            <span class="pl-tree__code">{{ $row['code'] }}</span>
                        @endif
                    </div>
                    <div class="pl-tree__cell pl-tree__cell--name">
                        <button type="button" class="pl-tree__name-btn" @click="toggleSection(@js($sectionKey))">
                            {{ $row['label'] ?? '' }}
                        </button>
                    </div>
                    <div class="pl-tree__cell pl-tree__cell--type">
                        <span class="pl-tree__type">{{ $typeLabel }}</span>
                    </div>
                    <div class="pl-tree__cell pl-tree__cell--amount {{ ! empty($row['is_cost']) ? 'is-cost' : 'is-revenue' }}">
                        {{ $row['amount_display'] ?? '' }}
                    </div>
                    @if($hasComparison)
                        <div class="pl-tree__cell pl-tree__cell--prior">{{ $row['prior_display'] ?? '—' }}</div>
                    @endif
                    <div class="pl-tree__cell pl-tree__cell--pct">{{ $row['pct_display'] ?? '' }}</div>
                </div>
            @elseif($type === 'group')
                <div
                    class="pl-tree__row pl-tree__row--group pl-tree__row--{{ $tone }} is-group"
                    x-show="isGroupRowVisible(@js($groupCode), @js($sectionKey))"
                    x-cloak
                >
                    <div class="pl-tree__cell pl-tree__cell--code" style="padding-left: {{ $indentPx }}px">
                        <button
                            type="button"
                            class="pl-tree__toggle"
                            @click="toggleGroup(@js($groupCode))"
                            :aria-expanded="isGroupExpanded(@js($groupCode))"
                            title="Expand or collapse"
                        >
                            <svg class="h-3.5 w-3.5 transition-transform" :class="isGroupExpanded(@js($groupCode)) && 'rotate-90'" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </button>
                        @if(! empty($row['code']))
                            <span class="pl-tree__code">{{ $row['code'] }}</span>
                        @endif
                    </div>
                    <div class="pl-tree__cell pl-tree__cell--name">
                        <button type="button" class="pl-tree__name-btn" @click="toggleGroup(@js($groupCode))">
                            {{ $row['label'] ?? '' }}
                        </button>
                    </div>
                    <div class="pl-tree__cell pl-tree__cell--type">
                        <span class="pl-tree__type">{{ $typeLabel }}</span>
                    </div>
                    <div class="pl-tree__cell pl-tree__cell--amount {{ ! empty($row['is_cost']) ? 'is-cost' : '' }}">
                        {{ $row['amount_display'] ?? '' }}
                    </div>
                    @if($hasComparison)
                        <div class="pl-tree__cell pl-tree__cell--prior">{{ $row['prior_display'] ?? '—' }}</div>
                    @endif
                    <div class="pl-tree__cell pl-tree__cell--pct">{{ $row['pct_display'] ?? '' }}</div>
                </div>
            @elseif($type === 'account')
                <div
                    class="pl-tree__row pl-tree__row--account pl-tree__row--{{ $tone }} {{ ! empty($row['is_subgroup']) ? 'is-subgroup' : '' }} {{ $isZero ? 'is-zero' : '' }}"
                    x-show="isAccountRowVisible(@js($groupCode), @js($sectionKey))"
                    x-cloak
                >
                    <div class="pl-tree__cell pl-tree__cell--code" style="padding-left: {{ $indentPx }}px">
                        <span class="pl-tree__toggle-spacer" aria-hidden="true"></span>
                        @if(! empty($row['code']))
                            <span class="pl-tree__code">{{ $row['code'] }}</span>
                        @endif
                    </div>
                    <div class="pl-tree__cell pl-tree__cell--name">
                        @if(! empty($row['gl_url']))
                            <a href="{{ $row['gl_url'] }}" class="pl-tree__name">{{ $row['label'] }}</a>
                        @else
                            <span class="pl-tree__name is-plain">{{ $row['label'] }}</span>
                        @endif
                    </div>
                    <div class="pl-tree__cell pl-tree__cell--type">
                        <span class="pl-tree__type">{{ $typeLabel }}</span>
                    </div>
                    <div class="pl-tree__cell pl-tree__cell--amount {{ ! empty($row['is_cost']) ? 'is-cost' : '' }}">
                        {{ $row['amount_display'] ?? '' }}
                    </div>
                    @if($hasComparison)
                        <div class="pl-tree__cell pl-tree__cell--prior">{{ $row['prior_display'] ?? '—' }}</div>
                    @endif
                    <div class="pl-tree__cell pl-tree__cell--pct">{{ $row['pct_display'] ?? '' }}</div>
                </div>
            @elseif($type === 'milestone')
                <div class="pl-tree__row pl-tree__row--milestone pl-tree__row--{{ $tone }} {{ $isFinal ? 'is-final' : '' }}">
                    <div class="pl-tree__cell pl-tree__cell--code">
                        <span class="pl-tree__toggle-spacer" aria-hidden="true"></span>
                    </div>
                    <div class="pl-tree__cell pl-tree__cell--name">
                        <span class="pl-tree__name is-plain is-strong">{{ $row['label'] ?? '' }}</span>
                    </div>
                    <div class="pl-tree__cell pl-tree__cell--type">
                        <span class="pl-tree__type">{{ $typeLabel }}</span>
                    </div>
                    <div class="pl-tree__cell pl-tree__cell--amount is-milestone">
                        {{ $row['amount_display'] ?? '' }}
                    </div>
                    @if($hasComparison)
                        <div class="pl-tree__cell pl-tree__cell--prior">{{ $row['prior_display'] ?? '—' }}</div>
                    @endif
                    <div class="pl-tree__cell pl-tree__cell--pct">{{ $row['pct_display'] ?? '' }}</div>
                </div>
            @endif
        @endforeach
    </div>

    <footer class="pl-tree__foot">
        @if(! empty($trust['last_journal_at']))
            <p>
                Posted through {{ $trust['last_journal_at'] }}
                @if(! empty($trust['last_journal_ref']))
                    · {{ $trust['last_journal_ref'] }}
                @endif
            </p>
        @endif
        <p class="print:hidden">Inactive accounts show 0.00. % is share of net revenue.</p>
    </footer>
</div>
