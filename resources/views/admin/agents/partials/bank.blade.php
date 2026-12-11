@php
    $inputClass = 'w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 placeholder-gray-500 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:placeholder-gray-400';
    $labelClass = 'mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300';
    $bank = array_merge([
        'account_name' => '',
        'account_number' => '',
        'bank_name' => '',
        'branch' => '',
        'routing' => '',
        'notes' => '',
    ], $bank ?? []);
@endphp

<div class="sm:col-span-2 lg:col-span-3 rounded-xl border border-gray-200 bg-gray-50/70 p-4 dark:border-gray-800 dark:bg-gray-800/30">
    <div class="mb-4">
        <h4 class="text-sm font-semibold text-gray-900 dark:text-white">Bank account</h4>
        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Used when a payment is sent to this agent. Leave blank if the account is not on file yet.</p>
    </div>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="bank_account_name" class="{{ $labelClass }}">Account name</label>
            <input type="text" id="bank_account_name" name="bank_account_name" value="{{ old('bank_account_name', $bank['account_name']) }}" class="{{ $inputClass }}" placeholder="Account holder">
        </div>
        <div>
            <label for="bank_account_number" class="{{ $labelClass }}">Account number</label>
            <input type="text" id="bank_account_number" name="bank_account_number" value="{{ old('bank_account_number', $bank['account_number']) }}" class="{{ $inputClass }}" placeholder="Account number">
        </div>
        <div>
            <label for="bank_name" class="{{ $labelClass }}">Bank</label>
            <input type="text" id="bank_name" name="bank_name" value="{{ old('bank_name', $bank['bank_name']) }}" class="{{ $inputClass }}" placeholder="e.g. Dutch-Bangla Bank">
        </div>
        <div>
            <label for="bank_branch" class="{{ $labelClass }}">Branch</label>
            <input type="text" id="bank_branch" name="bank_branch" value="{{ old('bank_branch', $bank['branch']) }}" class="{{ $inputClass }}" placeholder="e.g. Gulshan">
        </div>
        <div class="sm:col-span-2">
            <label for="bank_routing" class="{{ $labelClass }}">Routing number</label>
            <input type="text" id="bank_routing" name="bank_routing" value="{{ old('bank_routing', $bank['routing']) }}" class="{{ $inputClass }}" placeholder="Routing number">
        </div>
        @if(filled(old('bank_notes', $bank['notes'])))
            <div class="sm:col-span-2">
                <label for="bank_notes" class="{{ $labelClass }}">Other bank note</label>
                <textarea id="bank_notes" name="bank_notes" rows="2" class="{{ $inputClass }}">{{ old('bank_notes', $bank['notes']) }}</textarea>
            </div>
        @endif
    </div>
    @foreach(['bank_account_name', 'bank_account_number', 'bank_name', 'bank_branch', 'bank_routing', 'bank_notes'] as $bankField)
        @error($bankField)
            <p class="mt-2 text-sm text-error-600 dark:text-error-500">{{ $message }}</p>
        @enderror
    @endforeach
</div>
