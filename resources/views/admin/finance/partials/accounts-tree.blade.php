@props(['nodes', 'ancestorIds' => [], 'showBalance' => false])

@foreach($nodes as $node)
    @php
        $hasChildren = $node->relationLoaded('children') && $node->children->isNotEmpty();
        $childAncestorIds = array_merge($ancestorIds, [$node->id]);
        $indentPx = max(0, (int) $node->level) * 16;
        $rowBalance = 0.0;
        if ($showBalance && isset($coaSummary, $balancePeriod, $balanceClosing)) {
            $rowBalance = $coaSummary->rollupBalance($node, $balancePeriod, $balanceClosing);
        }
        $type = $node->type ?: 'asset';
    @endphp

    <div
        class="coa-tree__row coa-tree__row--{{ $type }} {{ $node->is_group ? 'is-group' : '' }} {{ $showBalance ? 'has-balance' : '' }}"
        @if(count($ancestorIds) > 0)
            x-show="isVisible(@js($ancestorIds))"
            x-cloak
        @endif
    >
        <div class="coa-tree__cell coa-tree__cell--code" style="padding-left: {{ $indentPx }}px">
            @if($hasChildren)
                <button
                    type="button"
                    class="coa-tree__toggle"
                    @click="toggle({{ $node->id }})"
                    :aria-expanded="isExpanded({{ $node->id }})"
                    title="Expand or collapse"
                >
                    <svg class="h-3.5 w-3.5 transition-transform" :class="isExpanded({{ $node->id }}) && 'rotate-90'" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </button>
            @else
                <span class="coa-tree__toggle-spacer" aria-hidden="true"></span>
            @endif
            <span class="coa-tree__code">{{ $node->code }}</span>
        </div>

        <div class="coa-tree__cell coa-tree__cell--name">
            <a href="{{ route('admin.accounts.show', $node) }}" class="coa-tree__name">{{ $node->name }}</a>
        </div>

        <div class="coa-tree__cell coa-tree__cell--type">
            <span class="coa-tree__type">{{ ucfirst($type) }}</span>
        </div>

        @if($showBalance)
            <div class="coa-tree__cell coa-tree__cell--balance">
                @if(abs($rowBalance) >= 0.01)
                    <span class="coa-tree__balance">{{ $currencyCode ?? 'BDT' }} {{ number_format($rowBalance, 2) }}</span>
                @else
                    <span class="coa-tree__dash">—</span>
                @endif
            </div>
        @endif

        <div class="coa-tree__cell coa-tree__cell--actions">
            <div class="coa-tree__actions">
                @if($node->is_group)
                    <a href="{{ route('admin.accounts.create', ['parent_id' => $node->id]) }}" class="erp-btn-action">Add</a>
                @endif
                <x-admin.action-view :href="route('admin.accounts.show', $node)" />
                <x-admin.action-edit :href="route('admin.accounts.edit', $node)" />
                <x-admin.action-delete
                    :action="route('admin.accounts.destroy', $node)"
                    :confirm="'Delete account '.$node->code.' — '.$node->name.'? This cannot be undone.'"
                />
            </div>
        </div>
    </div>

    @if($hasChildren)
        @include('admin.finance.partials.accounts-tree', [
            'nodes' => $node->children,
            'ancestorIds' => $childAncestorIds,
            'showBalance' => $showBalance,
        ])
    @endif
@endforeach
