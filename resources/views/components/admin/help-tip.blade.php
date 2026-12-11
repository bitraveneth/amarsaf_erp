@props([
    'label' => 'More information',
])

<span
    {{ $attributes->class(['erp-help-tip']) }}
    x-data="{
        open: false,
        pinned: false,
        top: 0,
        left: 0,
        place() {
            const rect = this.$refs.btn.getBoundingClientRect();
            const width = 256;
            const margin = 12;
            let left = rect.left + (rect.width / 2) - (width / 2);
            left = Math.max(margin, Math.min(left, window.innerWidth - width - margin));
            this.left = left;
            this.top = rect.bottom + 10;
        },
        show() {
            this.open = true;
            this.$nextTick(() => this.place());
        },
        hide() {
            if (! this.pinned) this.open = false;
        },
        toggle() {
            this.pinned = ! this.pinned;
            this.open = this.pinned;
            if (this.open) this.$nextTick(() => this.place());
        },
    }"
    @mouseenter="show()"
    @mouseleave="hide()"
>
    <button
        type="button"
        x-ref="btn"
        class="erp-help-tip__btn"
        aria-label="{{ $label }}"
        :aria-expanded="open.toString()"
        @click.stop="toggle()"
    >
        ?
    </button>
    <template x-teleport="body">
        <span
            role="tooltip"
            class="erp-help-tip__panel erp-help-tip__panel--fixed"
            x-show="open"
            x-cloak
            x-transition.opacity.duration.120ms
            :style="`top:${top}px;left:${left}px`"
            @click.outside="open = false; pinned = false"
        >
            {{ $slot }}
        </span>
    </template>
</span>
