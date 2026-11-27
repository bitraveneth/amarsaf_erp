@extends('layouts.app')

@section('content')
{{-- LOCAL-PENDING-PUSH: COA create/edit aligned to erp-page language — keep on next push. --}}
<div class="erp-page max-w-4xl">
    <x-admin.page-header
        :title="$account->exists ? 'Edit account' : 'Add account'"
        :subtitle="$account->exists
            ? 'Update ledger or group details for '.$account->code.'.'
            : 'Create a group or postable ledger under the chart of accounts.'"
        :eyebrow="$account->exists ? $account->code : 'Chart of accounts'"
    >
        <x-slot:actions>
            @if($account->exists)
                <a href="{{ route('admin.accounts.show', $account) }}" class="erp-btn-secondary">View account</a>
            @endif
            <a href="{{ route('admin.accounts.index') }}" class="erp-btn-secondary">Back to chart</a>
        </x-slot:actions>
    </x-admin.page-header>

    @if(session('status'))
        <div class="rounded-xl border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-800 dark:border-success-900/40 dark:bg-success-950/30 dark:text-success-300">
            {{ session('status') }}
        </div>
    @endif

    <div class="erp-table-card overflow-hidden">
        <div class="border-b border-gray-100 px-6 py-4 dark:border-gray-800">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="erp-h3">Account details</h2>
                    <p class="erp-caption">Code, name, type, and posting settings.</p>
                </div>
                <div id="account-type-preview" class="inline-flex items-center gap-2 text-sm"></div>
            </div>
        </div>

        <div class="p-6">
            <form action="{{ $account->exists ? route('admin.accounts.update', $account) : route('admin.accounts.store') }}" method="POST">
                @csrf
                @if($account->exists)
                    @method('PATCH')
                @endif

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Account Code (LOCAL-PENDING-PUSH: auto-generated + locked — keep on next push) -->
                    <div class="space-y-2">
                        <label for="code" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Account Code <span class="text-error-500">*</span>
                        </label>
                        <div class="relative group">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                                <svg class="h-5 w-5 text-gray-400 group-focus-within:text-brand-500 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 10-3 0M3.75 18H7.5" />
                                </svg>
                            </div>
                            <input type="text"
                                   id="code"
                                   name="code"
                                   value="{{ old('code', $account->code) }}"
                                   required
                                   @if($codeLocked ?? true) readonly @endif
                                   placeholder="Auto-generated"
                                   class="w-full rounded-xl border border-gray-200 bg-gray-50 pl-10 pr-4 py-3 text-sm text-gray-900 placeholder-gray-400 dark:border-gray-700 dark:bg-gray-800/80 dark:text-white dark:placeholder-gray-500 {{ ($codeLocked ?? true) ? 'cursor-not-allowed opacity-90' : '' }}">
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            @if($account->exists)
                                Account codes are locked after create so ledgers stay stable in reports and journals.
                            @else
                                Generated automatically from the parent group. Changes when you pick another parent.
                            @endif
                        </p>
                        @error('code')
                            <p class="text-sm text-error-600 dark:text-error-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Account Name -->
                    <div class="space-y-2">
                        <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Account Name <span class="text-error-500">*</span>
                        </label>
                        <div class="relative group">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                                <svg class="h-5 w-5 text-gray-400 group-focus-within:text-brand-500 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3.75 9h16.5m-16.5 6.75h16.5" />
                                </svg>
                            </div>
                            <input type="text" 
                                   id="name" 
                                   name="name" 
                                   value="{{ old('name', $account->name) }}" 
                                   required
                                   placeholder="e.g. Cash, Accounts Receivable, Inventory"
                                   class="w-full rounded-xl border border-gray-200 bg-white/50 pl-10 pr-4 py-3 text-sm text-gray-900 placeholder-gray-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800/50 dark:text-white dark:placeholder-gray-500 transition-all">
                        </div>
                        @error('name')
                            <p class="text-sm text-error-600 dark:text-error-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Parent group -->
                    <div class="space-y-2 md:col-span-2">
                        <label for="parent_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Parent group</label>
                        <select id="parent_id" name="parent_id" class="w-full rounded-xl border border-gray-200 bg-white/50 px-4 py-3 text-sm dark:border-gray-700 dark:bg-gray-800/50 dark:text-white">
                            <option value="">— Root level —</option>
                            @foreach(($groupAccounts ?? collect()) as $group)
                                <option value="{{ $group->id }}" @selected(old('parent_id', $account->parent_id ?? $parent?->id ?? null) == $group->id)>
                                    {{ str_repeat('— ', $group->level) }}{{ $group->code }} · {{ $group->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('parent_id')<p class="text-sm text-error-600">{{ $message }}</p>@enderror
                    </div>

                    <!-- Slug -->
                    <div class="space-y-2">
                        <label for="slug" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Slug (ledgers only)</label>
                        <input type="text" id="slug" name="slug" value="{{ old('slug', $account->slug) }}" placeholder="e.g. bank_brac"
                               class="w-full rounded-xl border border-gray-200 bg-white/50 px-4 py-3 text-sm dark:border-gray-700 dark:bg-gray-800/50 dark:text-white" />
                        @error('slug')<p class="text-sm text-error-600">{{ $message }}</p>@enderror
                    </div>

                    <!-- Report root -->
                    <div class="space-y-2">
                        <label for="report_root" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Report section</label>
                        <select id="report_root" name="report_root" class="w-full rounded-xl border border-gray-200 bg-white/50 px-4 py-3 text-sm dark:border-gray-700 dark:bg-gray-800/50 dark:text-white">
                            <option value="">Inherit from parent</option>
                            @foreach(\App\Models\Account::REPORT_ROOTS as $root)
                                <option value="{{ $root }}" @selected(old('report_root', $account->report_root) === $root)>{{ ucfirst($root) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Group vs ledger -->
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Account kind</label>
                        <label class="inline-flex items-center gap-2 text-sm">
                            <input type="checkbox" name="is_group" value="1" class="rounded border-gray-300" {{ old('is_group', $account->is_group) ? 'checked' : '' }} />
                            Non-posting group (cannot receive journal lines)
                        </label>
                    </div>

                    <!-- Account Type -->
                    <div class="space-y-2">
                        <label for="type" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Account Type <span class="text-error-500">*</span>
                        </label>
                        <div class="relative group">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                                <svg class="h-5 w-5 text-gray-400 group-focus-within:text-brand-500 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            @php
                                $currentType = old('type', $account->type ?? 'asset');
                                $typeColors = [
                                    'asset' => 'bg-success-100 text-success-700 dark:bg-success-500/20 dark:text-success-400',
                                    'liability' => 'bg-orange-100 text-orange-700 dark:bg-orange-500/20 dark:text-orange-400',
                                    'equity' => 'bg-brand-100 text-brand-700 dark:bg-brand-500/20 dark:text-brand-400',
                                    'income' => 'bg-blue-light-100 text-blue-light-700 dark:bg-blue-light-500/20 dark:text-blue-light-400',
                                    'expense' => 'bg-purple-100 text-purple-700 dark:bg-purple-500/20 dark:text-purple-400',
                                ];
                            @endphp
                            <select id="type" 
                                    name="type"
                                    class="w-full rounded-xl border border-gray-200 bg-white/50 pl-10 pr-10 py-3 text-sm text-gray-900 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800/50 dark:text-white appearance-none transition-all">
                                @foreach(['asset','liability','equity','income','expense'] as $type)
                                    <option value="{{ $type }}" {{ $currentType === $type ? 'selected' : '' }}>
                                        {{ ucfirst($type) }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </div>
                        </div>
                        @error('type')
                            <p class="text-sm text-error-600 dark:text-error-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Active Status -->
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Account Status
                        </label>
                        <div class="flex items-center h-10">
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" 
                                       name="is_active" 
                                       value="1" 
                                       class="sr-only peer"
                                       {{ old('is_active', $account->is_active ?? true) ? 'checked' : '' }}>
                                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-brand-300 dark:peer-focus:ring-brand-800 rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-brand-600"></div>
                                <span class="ms-3 text-sm font-medium text-gray-700 dark:text-gray-300">
                                    {{ old('is_active', $account->is_active ?? true) ? 'Active' : 'Inactive' }}
                                </span>
                            </label>
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Inactive accounts are hidden from dropdowns and cannot be used in new transactions</p>
                        @error('is_active')
                            <p class="text-sm text-error-600 dark:text-error-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- LOCAL-PENDING-PUSH: ledger opening balance amount-only (hidden for groups + expense). Keep on next push. --}}
                    @php
                        $obAmount = old('opening_balance', isset($openingBalance['amount']) && (float) $openingBalance['amount'] > 0
                            ? number_format((float) $openingBalance['amount'], 2, '.', '')
                            : '');
                        $ccy = config('app.currency', 'BDT');
                        $hasOpening = ! empty($openingBalance['journal_number']);
                    @endphp
                    {{-- LOCAL-PENDING-PUSH: explain when opening balance is unavailable — keep on next push. --}}
                    @if($account->exists && ! ($canSetOpeningBalance ?? false))
                        <div class="md:col-span-2 rounded-2xl border border-dashed border-gray-200 bg-gray-50/70 px-5 py-4 dark:border-gray-800 dark:bg-gray-900/30">
                            <p class="text-sm font-medium text-gray-900 dark:text-white">No opening balance on this account</p>
                            <p class="mt-1 text-xs leading-relaxed text-gray-600 dark:text-gray-400">
                                @if($account->is_group)
                                    This is a <span class="font-medium">group</span>. Groups only organise the tree — they cannot hold a balance.
                                    Set openings on the child <span class="font-medium">ledgers</span> under it, or use
                                    <a href="{{ route('admin.accounts.opening-balances') }}" class="erp-link">Opening balances</a>.
                                @elseif($account->type === 'expense')
                                    <span class="font-medium">Expense</span> ledgers do not take opening balances (standard practice — expenses start at zero each period).
                                @else
                                    Opening balance is only for active asset, liability, equity, and income ledgers.
                                @endif
                            </p>
                        </div>
                    @endif

                    {{-- LOCAL-PENDING-PUSH: plain opening amount field (same style as other inputs) — keep on next push. --}}
                    <div id="opening-balance-section"
                         class="space-y-2 {{ ($canSetOpeningBalance ?? false) ? '' : 'hidden' }}">
                        <input type="hidden" name="opening_balance_submitted" value="1" id="opening_balance_submitted" {{ ($canSetOpeningBalance ?? false) ? '' : 'disabled' }} />
                        <label for="opening_balance" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Opening amount
                        </label>
                        <input type="number"
                               id="opening_balance"
                               name="opening_balance"
                               value="{{ $obAmount }}"
                               min="0"
                               step="0.01"
                               placeholder="0.00"
                               class="w-full rounded-xl border border-gray-200 bg-white/50 px-4 py-3 text-sm tabular-nums text-gray-900 placeholder-gray-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800/50 dark:text-white dark:placeholder-gray-500" />
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            @if($hasOpening)
                                Posted {{ number_format((float) $openingBalance['amount'], 2) }} {{ $ccy }}
                                ({{ $openingBalance['journal_number'] }} · {{ $openingBalance['date'] ?? '—' }}).
                                Set 0 to clear.
                            @else
                                Optional. Leave empty if this ledger starts at zero.
                            @endif
                            <a href="{{ route('admin.accounts.opening-balances') }}" class="erp-link ml-1">All ledgers</a>
                        </p>
                        @error('opening_balance')
                            <p class="text-sm text-error-600 dark:text-error-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="mt-8 rounded-xl border border-gray-100 bg-gray-50/80 px-4 py-3 text-xs leading-relaxed text-gray-600 dark:border-gray-800 dark:bg-gray-900/40 dark:text-gray-400">
                    <span class="font-medium text-gray-800 dark:text-gray-200">Type guide:</span>
                    Asset = resources · Liability = obligations · Equity = owner interest · Income = revenue · Expense = costs
                </div>

                <div class="mt-8 flex items-center justify-end gap-3 border-t border-gray-100 pt-6 dark:border-gray-800">
                    <a href="{{ route('admin.accounts.index') }}" class="erp-btn-secondary">Cancel</a>
                    <button type="submit" class="erp-btn-primary">
                        {{ $account->exists ? 'Update account' : 'Save account' }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if($account->exists)
        {{-- LOCAL-PENDING-PUSH: type-to-confirm account delete — keep on next push. --}}
        <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900/40"
             x-data="{ confirmCode: '', required: @js($account->code) }">
            <div class="border-b border-gray-100 px-5 py-4 dark:border-gray-800">
                <p class="text-sm font-semibold text-gray-900 dark:text-white">Delete account</p>
                <p class="mt-1 text-xs leading-relaxed text-gray-500 dark:text-gray-400">
                    Prefer turning the account <span class="font-medium">Inactive</span> if it already has journals.
                    To delete permanently, type the account code
                    <span class="font-mono font-semibold text-gray-800 dark:text-gray-200">{{ $account->code }}</span>
                    below.
                </p>
            </div>
            <form action="{{ route('admin.accounts.destroy', $account) }}"
                  method="POST"
                  class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-end"
                  @submit="if (confirmCode !== required) { $event.preventDefault() }">
                @csrf
                @method('DELETE')
                <div class="min-w-0 flex-1 space-y-1.5">
                    <label for="delete_confirm_code" class="block text-xs font-medium text-gray-600 dark:text-gray-400">
                        Type <span class="font-mono">{{ $account->code }}</span> to confirm
                    </label>
                    <input id="delete_confirm_code"
                           type="text"
                           x-model="confirmCode"
                           autocomplete="off"
                           placeholder="{{ $account->code }}"
                           class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2.5 font-mono text-sm text-gray-900 placeholder-gray-400 focus:border-error-500 focus:ring-2 focus:ring-error-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                </div>
                <button type="submit"
                        class="inline-flex items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold transition"
                        :disabled="confirmCode !== required"
                        :class="confirmCode === required
                            ? 'bg-error-600 text-white hover:bg-error-700'
                            : 'cursor-not-allowed bg-gray-100 text-gray-400 dark:bg-gray-800 dark:text-gray-500'">
                    Delete permanently
                </button>
            </form>
        </div>
    @endif
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Account type preview
        const typeSelect = document.getElementById('type');
        const typePreview = document.getElementById('account-type-preview');
        const activeCheckbox = document.querySelector('input[name="is_active"]');
        const activeLabel = document.querySelector('span.ms-3');
        const groupCheckbox = document.querySelector('input[name="is_group"]');
        const openingSection = document.getElementById('opening-balance-section');
        const openingSubmitted = document.getElementById('opening_balance_submitted');
        const parentSelect = document.getElementById('parent_id');
        const codeInput = document.getElementById('code');
        const reportRootSelect = document.getElementById('report_root');
        const nextCodeUrl = @json($nextCodeUrl ?? null);
        const isCreate = @json(! $account->exists);

        const typeColors = {
            'asset': 'bg-success-100 text-success-700 dark:bg-success-500/20 dark:text-success-400',
            'liability': 'bg-orange-100 text-orange-700 dark:bg-orange-500/20 dark:text-orange-400',
            'equity': 'bg-brand-100 text-brand-700 dark:bg-brand-500/20 dark:text-brand-400',
            'income': 'bg-blue-light-100 text-blue-light-700 dark:bg-blue-light-500/20 dark:text-blue-light-400',
            'expense': 'bg-purple-100 text-purple-700 dark:bg-purple-500/20 dark:text-purple-400'
        };

        function updateTypePreview() {
            if (typeSelect && typePreview) {
                const selectedType = typeSelect.value;
                const colorClass = typeColors[selectedType] || 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-400';

                const hints = {
                    asset: 'Resources owned',
                    liability: 'Obligations owed',
                    equity: 'Owner interest',
                    income: 'Revenue',
                    expense: 'Operating costs'
                };

                typePreview.innerHTML = `
                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-medium capitalize ${colorClass}">
                        ${selectedType}
                    </span>
                    <span class="text-xs text-gray-500 dark:text-gray-400">${hints[selectedType] || ''}</span>
                `;
            }
        }

        function updateActiveStatus() {
            if (activeCheckbox && activeLabel) {
                activeLabel.textContent = activeCheckbox.checked ? 'Active' : 'Inactive';
            }
        }

        // LOCAL-PENDING-PUSH: show opening balance only for non-expense ledgers — keep on next push.
        function updateOpeningBalanceVisibility() {
            if (!openingSection) {
                return;
            }

            const isGroup = !!(groupCheckbox && groupCheckbox.checked);
            const type = typeSelect ? typeSelect.value : 'asset';
            const canSet = !isGroup && type !== 'expense';

            openingSection.classList.toggle('hidden', !canSet);
            if (openingSubmitted) {
                openingSubmitted.disabled = !canSet;
            }
        }

        if (typeSelect) {
            typeSelect.addEventListener('change', function () {
                updateTypePreview();
                updateOpeningBalanceVisibility();
            });
            updateTypePreview();
        }

        if (groupCheckbox) {
            groupCheckbox.addEventListener('change', updateOpeningBalanceVisibility);
        }

        if (activeCheckbox) {
            activeCheckbox.addEventListener('change', updateActiveStatus);
            updateActiveStatus();
        }

        // LOCAL-PENDING-PUSH: refresh locked auto code when parent changes on create — keep on next push.
        async function refreshAutoCode() {
            if (!isCreate || !nextCodeUrl || !codeInput) {
                return;
            }

            const parentId = parentSelect ? parentSelect.value : '';
            const url = new URL(nextCodeUrl, window.location.origin);
            if (parentId) {
                url.searchParams.set('parent_id', parentId);
            }

            try {
                const response = await fetch(url.toString(), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!response.ok) {
                    return;
                }
                const payload = await response.json();
                if (payload.code) {
                    codeInput.value = payload.code;
                }
                if (payload.type && typeSelect && !typeSelect.dataset.userTouched) {
                    typeSelect.value = payload.type;
                    updateTypePreview();
                    updateOpeningBalanceVisibility();
                }
                if (payload.report_root && reportRootSelect && !reportRootSelect.value) {
                    reportRootSelect.value = payload.report_root;
                }
            } catch (e) {
                // Keep the server-rendered suggested code if the request fails.
            }
        }

        if (parentSelect && isCreate) {
            parentSelect.addEventListener('change', refreshAutoCode);
        }

        if (typeSelect) {
            typeSelect.addEventListener('change', function () {
                typeSelect.dataset.userTouched = '1';
            });
        }

        updateOpeningBalanceVisibility();
    });
</script>
@endpush
@endsection