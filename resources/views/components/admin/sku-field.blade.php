{{-- LOCAL-PENDING-PUSH: auto SKU only (locked, no manual numbering) — keep on next push. --}}
@props([
    'value' => '',
    'label' => 'SKU',
    'required' => true,
    'productType' => 'finished',
    'materialHint' => null,
    'readonly' => false,
    'locked' => false, // auto-generate + never editable
    'compact' => false,
])

@php
    $isLocked = $locked || $readonly;
    $inputClass = 'w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-mono uppercase tracking-wide text-gray-900 placeholder-gray-500 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:placeholder-gray-400';
    $labelClass = 'mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300';
@endphp

<div x-data="skuField(@js([
    'initial' => old('sku', $value),
    'productType' => $productType,
    'suggestUrl' => route('admin.products.suggest-sku'),
    'hint' => $materialHint ?: 'Code is generated automatically. Manual numbering is not allowed.',
    'locked' => $isLocked,
    'autoRefresh' => (bool) $locked && ! $readonly,
]))" @class(['max-w-md' => $compact])>
    <label for="sku" class="{{ $labelClass }}">
        {{ $label !== '' ? $label : 'SKU' }}
        @if($required)
            <span class="text-error-500">*</span>
        @endif
    </label>
    <div>
        <input type="text"
               id="sku"
               name="sku"
               x-model="sku"
               value="{{ old('sku', $value) }}"
               @if($required) required @endif
               @if($isLocked) readonly @endif
               placeholder="Auto-generated"
               class="{{ $inputClass }} {{ $isLocked ? 'cursor-not-allowed bg-gray-50 opacity-95 dark:bg-gray-800/50' : '' }}" />
    </div>
    <p @class(['mt-1 text-xs text-gray-500 dark:text-gray-400', 'truncate' => $compact]) x-text="hint"></p>
    @error('sku')
        <p class="mt-1 text-sm text-error-600 dark:text-error-500">{{ $message }}</p>
    @enderror
</div>

@once
    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('skuField', (config) => ({
                    sku: config.initial || '',
                    hint: config.hint,
                    locked: !!config.locked,
                    autoRefresh: !!config.autoRefresh,
                    async generateSku() {
                        const packagingSelect = document.getElementById('packaging_type_id');
                        const packagingOption = packagingSelect?.selectedOptions?.[0];
                        const packagingCode = packagingOption
                            ? (packagingOption.getAttribute('data-code') || '').trim()
                            : '';

                        const params = new URLSearchParams({
                            product_type: document.getElementById('product_type')?.value || config.productType || 'finished',
                            size: document.getElementById('size')?.value || '',
                            uom: document.getElementById('uom')?.value || '',
                            packaging: packagingCode,
                            material_category_id: document.getElementById('material_category_id')?.value || '',
                        });

                        const response = await fetch(`${config.suggestUrl}?${params.toString()}`, {
                            headers: { 'Accept': 'application/json' },
                        });

                        if (!response.ok) {
                            return;
                        }

                        const payload = await response.json();
                        this.sku = payload.sku || this.sku;
                        if (payload.hint) {
                            this.hint = payload.hint;
                        } else if (this.locked) {
                            this.hint = 'Code is generated automatically. Manual numbering is not allowed.';
                        }
                    },
                    bindAutoRefresh() {
                        if (!this.autoRefresh) {
                            return;
                        }

                        ['product_type', 'size', 'uom', 'packaging_type_id', 'material_category_id'].forEach((id) => {
                            const el = document.getElementById(id);
                            if (el) {
                                el.addEventListener('change', () => this.generateSku());
                            }
                        });
                    },
                    init() {
                        this.bindAutoRefresh();
                        if (this.autoRefresh || !this.sku) {
                            this.generateSku();
                        }
                    },
                }));
            });
        </script>
    @endpush
@endonce
