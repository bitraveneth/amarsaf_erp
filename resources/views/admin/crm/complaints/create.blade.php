@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <x-admin.page-header title="Log a complaint" subtitle="Record what the shop reported. This does not post to accounts.">
        <x-slot:actions>
            <a href="{{ route('admin.complaints.index') }}" class="erp-btn-secondary">Back</a>
        </x-slot:actions>
    </x-admin.page-header>

    <form method="POST" action="{{ route('admin.complaints.store') }}" class="erp-form-card space-y-5 p-6">
        @csrf
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-2 block text-sm font-medium" for="category">Category</label>
                <select id="category" name="category" required class="erp-input w-full">
                    <option value="">Select category…</option>
                    @foreach($categories as $category)
                        <option value="{{ $category }}" @selected(old('category') === $category)>{{ $category }}</option>
                    @endforeach
                </select>
                @error('category')<p class="mt-1 text-sm text-error-600">{{ $message }}</p>@enderror
            </div>
            <div>
            <label class="mb-2 block text-sm font-medium" for="subject">Subject</label>
            <input id="subject" name="subject" value="{{ old('subject') }}" required class="erp-input w-full" placeholder="Late delivery, leaking jar, short carton">
            @error('subject')<p class="mt-1 text-sm text-error-600">{{ $message }}</p>@enderror
            </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-2 block text-sm font-medium" for="agent_id">Shop</label>
                <select id="agent_id" name="agent_id" class="erp-input w-full">
                    <option value="">—</option>
                    @foreach($agents as $agent)
                        <option value="{{ $agent->id }}" @selected((string) old('agent_id') === (string) $agent->id)>
                            {{ $agent->name }}{{ $agent->district ? ' · '.$agent->district : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-2 block text-sm font-medium" for="employee_id">Logged by</label>
                <select id="employee_id" name="employee_id" class="erp-input w-full">
                    <option value="">—</option>
                    @foreach($employees as $employee)
                        <option value="{{ $employee->id }}" @selected((string) old('employee_id') === (string) $employee->id)>{{ $employee->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-2 block text-sm font-medium" for="product_id">Product</label>
                <select id="product_id" name="product_id" class="erp-input w-full">
                    <option value="">—</option>
                    @foreach($products as $product)
                        <option value="{{ $product->id }}" @selected((string) old('product_id') === (string) $product->id)>{{ $product->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-2 block text-sm font-medium" for="opened_at">Date</label>
                <input id="opened_at" name="opened_at" value="{{ old('opened_at', now()->toDateString()) }}" required class="erp-input js-erp-date w-full" autocomplete="off">
            </div>
        </div>
        <div>
            <label class="mb-2 block text-sm font-medium" for="details">What happened</label>
            <textarea id="details" name="details" rows="4" class="erp-input w-full">{{ old('details') }}</textarea>
        </div>
        <button type="submit" class="erp-btn-primary">Save complaint</button>
    </form>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const input = document.getElementById('opened_at');
        if (!input || !window.flatpickr) {
            return;
        }
        window.flatpickr(input, {
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'd M Y',
            allowInput: false,
            disableMobile: true,
            onReady(_dates, _str, instance) {
                if (instance.altInput) {
                    instance.altInput.className = input.className;
                }
            },
        });
    });
</script>
@endsection
