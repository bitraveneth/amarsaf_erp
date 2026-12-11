@php
    $choices = \App\Models\LogisticsMasterOption::statusChoices($includeDelivered ?? true);
    $selectedStatus = $selected ?? null;
    if ($selectedStatus && ! collect($choices)->contains(fn ($choice) => $choice['code'] === $selectedStatus)) {
        $choices[] = [
            'code' => $selectedStatus,
            'name' => \App\Models\LogisticsMasterOption::label($selectedStatus),
        ];
    }
@endphp
@foreach($choices as $status)
    <option value="{{ $status['code'] }}" @selected($selectedStatus === $status['code'])>{{ $status['name'] }}</option>
@endforeach
