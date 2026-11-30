@props([
    'name' => 'payment_instrument_id',
    'label' => 'Paid from',
    'required' => true,
    'selected' => null,
    'categories' => null,
    'hint' => 'Posts to this ledger account.',
    'inputClass' => 'erp-input',
    'id' => null,
])

@php
    $fieldId = $id ?: $name;
    $categories = $categories ?? ($paymentCategories ?? collect());
    $selectedId = (int) old($name, $selected ?? ($defaultPaymentInstrumentId ?? 0));
@endphp

<div {{ $attributes->class(['flex flex-col gap-1.5']) }}>
    <label for="{{ $fieldId }}" class="text-theme-sm font-medium text-gray-700 dark:text-gray-300">
        {{ $label }}
        @if($required)
            <span class="text-error-500">*</span>
        @endif
    </label>
    <select
        id="{{ $fieldId }}"
        name="{{ $name }}"
        @if($required) required @endif
        class="{{ $inputClass }}"
    >
        @forelse($categories as $paymentCategory)
            <optgroup label="{{ $paymentCategory->name }}">
                @foreach($paymentCategory->instruments as $instrument)
                    <option value="{{ $instrument->id }}" @selected($selectedId === (int) $instrument->id)>
                        {{ $instrument->label() }}
                        @if($instrument->account) → {{ $instrument->account->code }} @endif
                    </option>
                @endforeach
            </optgroup>
        @empty
            <option value="">No bank or cash accounts configured</option>
        @endforelse
    </select>
    @if($hint)
        <p class="text-theme-xs text-gray-500 dark:text-gray-400">{{ $hint }}</p>
    @endif
    @error($name)
        <p class="text-theme-xs text-error-600">{{ $message }}</p>
    @enderror
</div>
