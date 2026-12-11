@php
    $districtName = $name ?? 'district';
    $districtValue = old($districtName, $value ?? '');
    $districts = \App\Models\SalesMasterOption::names(\App\Models\SalesMasterOption::DISTRICT);
    $districtClass = $inputClass ?? 'erp-input w-full';
@endphp
<label for="{{ $districtName }}" class="{{ $labelClass ?? 'mb-2 block text-sm font-medium' }}">District</label>
<select id="{{ $districtName }}" name="{{ $districtName }}" class="{{ $districtClass }}">
    <option value="">Select district…</option>
    @foreach($districts as $district)
        <option value="{{ $district }}" @selected($districtValue === $district)>{{ $district }}</option>
    @endforeach
    @if(filled($districtValue) && ! in_array($districtValue, $districts, true))
        <option value="{{ $districtValue }}" selected>{{ $districtValue }}</option>
    @endif
</select>
<p class="mt-1 text-xs text-gray-500">From <a href="{{ route('admin.crm-master.index') }}" class="text-brand-600">CRM master</a>.</p>
