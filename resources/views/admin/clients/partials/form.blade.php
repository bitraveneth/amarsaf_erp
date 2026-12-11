@php
    $isCompany = old('client_type', $client->client_type ?? 'person') === 'company';
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif
    @if(($next ?? null) === 'order')
        <input type="hidden" name="next" value="order">
    @endif

    <section class="erp-form-card overflow-hidden">
        <div class="border-b border-gray-100 px-5 py-4 dark:border-gray-800 sm:px-6">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-600">01 · Buyer</p>
            <h2 class="mt-1 text-base font-semibold text-gray-900 dark:text-white">Person or company</h2>
            <p class="mt-0.5 text-sm text-gray-500">A company needs a contact person. A person can be the buyer themselves.</p>
        </div>
        <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
            <div class="sm:col-span-2">
                <span class="mb-2 block text-sm font-medium">Client type</span>
                <div class="flex flex-wrap gap-3">
                    <label class="erp-input flex items-center gap-2">
                        <input type="radio" name="client_type" value="person" @checked(! $isCompany)>
                        Person
                    </label>
                    <label class="erp-input flex items-center gap-2">
                        <input type="radio" name="client_type" value="company" @checked($isCompany)>
                        Company
                    </label>
                </div>
            </div>
            <div class="sm:col-span-2">
                <label class="mb-2 block text-sm font-medium" for="name">Name</label>
                <input id="name" name="name" value="{{ old('name', $client->name) }}" required class="erp-input w-full" placeholder="Person name or company name">
                @error('name')<p class="mt-1 text-sm text-error-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-2 block text-sm font-medium" for="contact_name">Contact person</label>
                <input id="contact_name" name="contact_name" value="{{ old('contact_name', $client->contact_name) }}" class="erp-input w-full" placeholder="Who we speak to">
                @error('contact_name')<p class="mt-1 text-sm text-error-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-2 block text-sm font-medium" for="phone">Phone</label>
                <input id="phone" name="phone" value="{{ old('phone', $client->phone) }}" class="erp-input w-full" placeholder="+880 1XXX-XXXXXX">
                @error('phone')<p class="mt-1 text-sm text-error-600">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label class="mb-2 block text-sm font-medium" for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $client->email) }}" class="erp-input w-full" placeholder="accounts@company.com">
                @error('email')<p class="mt-1 text-sm text-error-600">{{ $message }}</p>@enderror
            </div>
        </div>
    </section>

    <section class="erp-form-card overflow-hidden">
        <div class="border-b border-gray-100 px-5 py-4 dark:border-gray-800 sm:px-6">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-600">02 · Address</p>
            <h2 class="mt-1 text-base font-semibold text-gray-900 dark:text-white">Where to deliver</h2>
        </div>
        <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
            <div>
                <label class="mb-2 block text-sm font-medium" for="division">Division</label>
                <select id="division" name="division" class="erp-input w-full">
                    <option value="">Select division…</option>
                    @foreach(\App\Models\Client::DIVISIONS as $division)
                        <option value="{{ $division }}" @selected(old('division', $client->division) === $division)>{{ $division }}</option>
                    @endforeach
                </select>
                @error('division')<p class="mt-1 text-sm text-error-600">{{ $message }}</p>@enderror
            </div>
            <div>
                @include('admin.sales.partials.district-field', ['value' => $client->district])
                @error('district')<p class="mt-1 text-sm text-error-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-2 block text-sm font-medium" for="postal_code">Postal code</label>
                <input id="postal_code" name="postal_code" value="{{ old('postal_code', $client->postal_code) }}" class="erp-input w-full" placeholder="1212">
                @error('postal_code')<p class="mt-1 text-sm text-error-600">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label class="mb-2 block text-sm font-medium" for="address">Street address</label>
                <textarea id="address" name="address" rows="3" class="erp-input w-full" placeholder="House, road, area">{{ old('address', $client->address) }}</textarea>
                @error('address')<p class="mt-1 text-sm text-error-600">{{ $message }}</p>@enderror
            </div>
        </div>
    </section>

    <section class="erp-form-card overflow-hidden">
        <div class="border-b border-gray-100 px-5 py-4 dark:border-gray-800 sm:px-6">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-600">03 · Notes</p>
            <h2 class="mt-1 text-base font-semibold text-gray-900 dark:text-white">Anything the sales desk should remember</h2>
        </div>
        <div class="p-5 sm:p-6">
            <textarea id="notes" name="notes" rows="3" class="erp-input w-full">{{ old('notes', $client->notes) }}</textarea>
        </div>
    </section>

    <button type="submit" class="erp-btn-primary">{{ $submitLabel }}</button>
</form>
