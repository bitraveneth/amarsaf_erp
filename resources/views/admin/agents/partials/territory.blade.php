@php
    $inputClass = 'w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white';
    $labelClass = 'mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300';
    $zoneValue = old('zone', $agent->zone ?? '');
    $areaValue = old('area', $agent->area ?? '');
    $channelValue = old('channel', $agent->channel ?? 'distributor');
    $agentNumber = $agent->special_code ?? null;
@endphp

<div>
    <label for="area" class="{{ $labelClass }}">Area</label>
    <select id="area" name="area" class="{{ $inputClass }}">
        <option value="">Select area…</option>
        @foreach($areas as $area)
            <option value="{{ $area }}" @selected($areaValue === $area)>{{ $area }}</option>
        @endforeach
        @if(filled($areaValue) && ! in_array($areaValue, $areas, true))
            <option value="{{ $areaValue }}" selected>{{ $areaValue }}</option>
        @endif
    </select>
    <p class="mt-1 text-xs text-gray-500">From <a href="{{ route('admin.agent-master.index') }}" class="text-brand-600">Agent master</a>.</p>
    @error('area')
        <p class="mt-1 text-sm text-error-600 dark:text-error-500">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="zone" class="{{ $labelClass }}">Zone</label>
    <select id="zone" name="zone" class="{{ $inputClass }}">
        <option value="">Select zone…</option>
        @foreach($zones as $zone)
            <option value="{{ $zone }}" @selected($zoneValue === $zone)>{{ $zone }}</option>
        @endforeach
        @if(filled($zoneValue) && ! in_array($zoneValue, $zones, true))
            <option value="{{ $zoneValue }}" selected>{{ $zoneValue }}</option>
        @endif
    </select>
    <p class="mt-1 text-xs text-gray-500">From <a href="{{ route('admin.agent-master.index') }}" class="text-brand-600">Agent master</a>.</p>
    @error('zone')
        <p class="mt-1 text-sm text-error-600 dark:text-error-500">{{ $message }}</p>
    @enderror
</div>

<div>
    @include('admin.sales.partials.district-field', [
        'value' => $agent->district ?? null,
        'labelClass' => $labelClass,
        'inputClass' => $inputClass,
    ])
    @error('district')
        <p class="mt-1 text-sm text-error-600 dark:text-error-500">{{ $message }}</p>
    @enderror
</div>

<div>
    <label for="channel" class="{{ $labelClass }}">Category <span class="text-error-500">*</span></label>
    <select id="channel" name="channel" x-model="channel" class="{{ $inputClass }}">
        @foreach($categories as $category)
            <option value="{{ $category->code }}" @selected($channelValue === $category->code)>{{ $category->name }}</option>
        @endforeach
    </select>
    <p class="mt-1 text-xs text-gray-500">Distributor, dealer, sub-dealer, or a category added in Agent master.</p>
    @error('channel')
        <p class="mt-1 text-sm text-error-600 dark:text-error-500">{{ $message }}</p>
    @enderror
</div>

<div>
    <label class="{{ $labelClass }}">Agent number</label>
    @if(filled($agentNumber))
        <input type="text" value="{{ $agentNumber }}" readonly class="{{ $inputClass }} bg-gray-50 dark:bg-gray-800/80">
        <p class="mt-1 text-xs text-gray-500">This number stays with the agent.</p>
    @else
        <input type="text" value="Assigned when you save" readonly class="{{ $inputClass }} bg-gray-50 text-gray-500 dark:bg-gray-800/80">
        <p class="mt-1 text-xs text-gray-500">Built from the zone and area, for example DN-MIR-0001.</p>
    @endif
</div>
