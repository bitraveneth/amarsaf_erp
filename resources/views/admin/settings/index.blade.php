@extends('layouts.app')

@section('content')
@php
    $currencyOptions = [
        ['code' => 'AED', 'label' => 'AED · UAE Dirham'],
        ['code' => 'AUD', 'label' => 'AUD · Australian Dollar'],
        ['code' => 'BDT', 'label' => 'BDT · Bangladeshi Taka'],
        ['code' => 'CAD', 'label' => 'CAD · Canadian Dollar'],
        ['code' => 'CHF', 'label' => 'CHF · Swiss Franc'],
        ['code' => 'CNY', 'label' => 'CNY · Chinese Yuan'],
        ['code' => 'EUR', 'label' => 'EUR · Euro'],
        ['code' => 'GBP', 'label' => 'GBP · British Pound'],
        ['code' => 'HKD', 'label' => 'HKD · Hong Kong Dollar'],
        ['code' => 'INR', 'label' => 'INR · Indian Rupee'],
        ['code' => 'JPY', 'label' => 'JPY · Japanese Yen'],
        ['code' => 'KWD', 'label' => 'KWD · Kuwaiti Dinar'],
        ['code' => 'MYR', 'label' => 'MYR · Malaysian Ringgit'],
        ['code' => 'NPR', 'label' => 'NPR · Nepalese Rupee'],
        ['code' => 'PKR', 'label' => 'PKR · Pakistani Rupee'],
        ['code' => 'QAR', 'label' => 'QAR · Qatari Riyal'],
        ['code' => 'SAR', 'label' => 'SAR · Saudi Riyal'],
        ['code' => 'SGD', 'label' => 'SGD · Singapore Dollar'],
        ['code' => 'THB', 'label' => 'THB · Thai Baht'],
        ['code' => 'USD', 'label' => 'USD · US Dollar'],
    ];
    $settingsPageState = [
        'primary' => old('brand_primary_color', $settings['brand_primary_color']),
        'secondary' => old('brand_secondary_color', $settings['brand_secondary_color']),
        'defaultPrimary' => $defaultThemeColors['primary'],
        'defaultSecondary' => $defaultThemeColors['secondary'],
        'textLight' => old('text_color_light', $settings['text_color_light']),
        'textDark' => old('text_color_dark', $settings['text_color_dark']),
        'defaultTextLight' => $defaultThemeColors['textLight'],
        'defaultTextDark' => $defaultThemeColors['textDark'],
        'canvasLight' => old('canvas_color_light', $settings['canvas_color_light']),
        'cardLight' => old('card_color_light', $settings['card_color_light']),
        'mutedLight' => old('muted_color_light', $settings['muted_color_light']),
        'borderLight' => old('border_color_light', $settings['border_color_light']),
        'canvasDark' => old('canvas_color_dark', $settings['canvas_color_dark']),
        'cardDark' => old('card_color_dark', $settings['card_color_dark']),
        'mutedDark' => old('muted_color_dark', $settings['muted_color_dark']),
        'borderDark' => old('border_color_dark', $settings['border_color_dark']),
        'success' => old('status_success_color', $settings['status_success_color']),
        'warning' => old('status_warning_color', $settings['status_warning_color']),
        'danger' => old('status_danger_color', $settings['status_danger_color']),
        'defaultCanvasLight' => $defaultThemeColors['canvas_color_light'],
        'defaultCardLight' => $defaultThemeColors['card_color_light'],
        'defaultMutedLight' => $defaultThemeColors['muted_color_light'],
        'defaultBorderLight' => $defaultThemeColors['border_color_light'],
        'defaultCanvasDark' => $defaultThemeColors['canvas_color_dark'],
        'defaultCardDark' => $defaultThemeColors['card_color_dark'],
        'defaultMutedDark' => $defaultThemeColors['muted_color_dark'],
        'defaultBorderDark' => $defaultThemeColors['border_color_dark'],
        'defaultSuccess' => $defaultThemeColors['status_success_color'],
        'defaultWarning' => $defaultThemeColors['status_warning_color'],
        'defaultDanger' => $defaultThemeColors['status_danger_color'],
        'currencyCode' => old('currency_code', $settings['currency_code']),
        'currencySymbol' => old('currency_symbol', $settings['currency_symbol']),
        'currencySymbols' => [
            'AED' => 'د.إ',
            'AUD' => '$',
            'BDT' => '৳',
            'CAD' => '$',
            'CHF' => 'CHF',
            'CNY' => '¥',
            'EUR' => '€',
            'GBP' => '£',
            'HKD' => '$',
            'INR' => '₹',
            'JPY' => '¥',
            'KWD' => 'د.ك',
            'MYR' => 'RM',
            'NPR' => 'रू',
            'PKR' => '₨',
            'QAR' => 'ر.ق',
            'SAR' => '﷼',
            'SGD' => '$',
            'THB' => '฿',
            'USD' => '$',
        ],
    ];
    $currencySymbolOptions = collect($settingsPageState['currencySymbols'])
        ->map(fn ($symbol, $code) => ['code' => $code, 'symbol' => $symbol])
        ->values()
        ->all();
    $brandPreviewName = old('brand_name', $settings['brand_name'])
        ?: old('company_name', $settings['company_name'])
        ?: $settings['app_name'];
    $brandPreviewInitials = strtoupper(mb_substr(
        collect(preg_split('/[^A-Za-z0-9]+/', $brandPreviewName, -1, PREG_SPLIT_NO_EMPTY) ?: [])
            ->map(fn ($part) => mb_substr($part, 0, 1))
            ->implode('') ?: $brandPreviewName,
        0,
        2
    ));
    $tabErrorMap = [
        'brand' => ['brand_name', 'company_name', 'company_email', 'company_phone', 'company_address', 'company_bank_account_name', 'company_bank_account_number', 'company_bank_name', 'company_bank_branch', 'company_bank_routing', 'invoice_signatory_name', 'invoice_signatory_title', 'company_logo', 'remove_logo', 'header_notice_enabled', 'header_notice_message', 'header_notice_type', 'header_notice_link'],
        'currency' => ['currency_code', 'currency_symbol'],
        'colors' => array_merge(
            ['brand_primary_color', 'brand_secondary_color', 'text_color_light', 'text_color_dark', 'default_theme_mode'],
            array_keys(\App\Helpers\SystemSettings::appearanceDefaults())
        ),
        'sms' => ['sms_provider', 'sms_base_url', 'sms_api_key', 'sms_api_secret', 'sms_sender_id'],
        'smtp' => ['smtp_host', 'smtp_port', 'smtp_encryption', 'smtp_username', 'smtp_password', 'mail_from_address', 'mail_from_name'],
        'database' => ['backup', 'backup_file', 'filename', 'confirm_restore', 'restore', 'restore_after_import'],
    ];
    $initialSettingsTab = in_array(request('tab'), ['brand', 'colors', 'currency', 'sms', 'smtp', 'database'], true)
        ? request('tab')
        : 'brand';

    if (($errors ?? null) && $errors->any()) {
        $errorKeys = array_keys($errors->getMessages());

        foreach ($tabErrorMap as $tab => $fieldKeys) {
            if (collect($errorKeys)->contains(fn ($key) => in_array($key, $fieldKeys, true))) {
                $initialSettingsTab = $tab;
                break;
            }
        }
    }
@endphp
<div x-data="{
        activeTab: @js($initialSettingsTab),
        primary: @js($settingsPageState['primary']),
        secondary: @js($settingsPageState['secondary']),
        defaultPrimary: @js($settingsPageState['defaultPrimary']),
        defaultSecondary: @js($settingsPageState['defaultSecondary']),
        textLight: @js($settingsPageState['textLight']),
        textDark: @js($settingsPageState['textDark']),
        defaultTextLight: @js($settingsPageState['defaultTextLight']),
        defaultTextDark: @js($settingsPageState['defaultTextDark']),
        canvasLight: @js($settingsPageState['canvasLight']),
        cardLight: @js($settingsPageState['cardLight']),
        mutedLight: @js($settingsPageState['mutedLight']),
        borderLight: @js($settingsPageState['borderLight']),
        canvasDark: @js($settingsPageState['canvasDark']),
        cardDark: @js($settingsPageState['cardDark']),
        mutedDark: @js($settingsPageState['mutedDark']),
        borderDark: @js($settingsPageState['borderDark']),
        success: @js($settingsPageState['success']),
        warning: @js($settingsPageState['warning']),
        danger: @js($settingsPageState['danger']),
        defaultCanvasLight: @js($settingsPageState['defaultCanvasLight']),
        defaultCardLight: @js($settingsPageState['defaultCardLight']),
        defaultMutedLight: @js($settingsPageState['defaultMutedLight']),
        defaultBorderLight: @js($settingsPageState['defaultBorderLight']),
        defaultCanvasDark: @js($settingsPageState['defaultCanvasDark']),
        defaultCardDark: @js($settingsPageState['defaultCardDark']),
        defaultMutedDark: @js($settingsPageState['defaultMutedDark']),
        defaultBorderDark: @js($settingsPageState['defaultBorderDark']),
        defaultSuccess: @js($settingsPageState['defaultSuccess']),
        defaultWarning: @js($settingsPageState['defaultWarning']),
        defaultDanger: @js($settingsPageState['defaultDanger']),
        currencyCode: @js($settingsPageState['currencyCode']),
        currencySymbol: @js($settingsPageState['currencySymbol']),
        currencySymbols: @js($settingsPageState['currencySymbols']),
        resetThemeColors() {
            this.primary = this.defaultPrimary;
            this.secondary = this.defaultSecondary;
            this.textLight = this.defaultTextLight;
            this.textDark = this.defaultTextDark;
            this.canvasLight = this.defaultCanvasLight;
            this.cardLight = this.defaultCardLight;
            this.mutedLight = this.defaultMutedLight;
            this.borderLight = this.defaultBorderLight;
            this.canvasDark = this.defaultCanvasDark;
            this.cardDark = this.defaultCardDark;
            this.mutedDark = this.defaultMutedDark;
            this.borderDark = this.defaultBorderDark;
            this.success = this.defaultSuccess;
            this.warning = this.defaultWarning;
            this.danger = this.defaultDanger;
        },
        syncCurrencySymbol() {
            const mapped = this.currencySymbols[this.currencyCode];
            if (mapped) {
                this.currencySymbol = mapped;
            }
        }
    }"
    class="space-y-6">
    <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">Application settings</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Keep branding, money settings, communication gateways, and backups in one place.
            </p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white px-4 py-3 text-sm text-gray-600 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
            <span class="font-semibold text-gray-900 dark:text-white">Live preview:</span>
            <x-brand-mark variant="inline" class="ml-3 align-middle" />
        </div>
    </div>

    @if($errors->any())
        @php
            $nonBackupErrors = collect($errors->getMessages())->except(['backup', 'backup_file']);
        @endphp
        @if($errors->has('backup') || $errors->has('backup_file'))
            <div class="rounded-xl border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-300">
                <div class="font-semibold">Database backup</div>
                @if($errors->has('backup'))
                    <p class="mt-1">{{ $errors->first('backup') }}</p>
                @endif
                @if($errors->has('backup_file'))
                    <p class="mt-1">{{ $errors->first('backup_file') }}</p>
                @endif
            </div>
        @endif
        @if($nonBackupErrors->isNotEmpty())
        <div class="rounded-xl border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-300">
            <div class="font-semibold">Please review the form.</div>
            <ul class="mt-2 space-y-1">
                @foreach($nonBackupErrors->flatten() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif
    @endif

    <div class="rounded-2xl border border-gray-200 bg-white p-2 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
        <div class="flex gap-2 overflow-x-auto" role="tablist" aria-label="Application settings sections">
            <button type="button"
                    @click="activeTab = 'brand'"
                    :class="activeTab === 'brand'
                        ? 'bg-brand-500 text-white shadow-theme-xs'
                        : 'bg-transparent text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800'"
                    class="inline-flex shrink-0 items-center rounded-xl px-4 py-2.5 text-sm font-semibold transition">
                Brand
            </button>
            <button type="button"
                    @click="activeTab = 'colors'"
                    :class="activeTab === 'colors'
                        ? 'bg-brand-500 text-white shadow-theme-xs'
                        : 'bg-transparent text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800'"
                    class="inline-flex shrink-0 items-center rounded-xl px-4 py-2.5 text-sm font-semibold transition">
                Colors
            </button>
            <button type="button"
                    @click="activeTab = 'currency'"
                    :class="activeTab === 'currency'
                        ? 'bg-brand-500 text-white shadow-theme-xs'
                        : 'bg-transparent text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800'"
                    class="inline-flex shrink-0 items-center rounded-xl px-4 py-2.5 text-sm font-semibold transition">
                Currency
            </button>
            <button type="button"
                    @click="activeTab = 'sms'"
                    :class="activeTab === 'sms'
                        ? 'bg-brand-500 text-white shadow-theme-xs'
                        : 'bg-transparent text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800'"
                    class="inline-flex shrink-0 items-center rounded-xl px-4 py-2.5 text-sm font-semibold transition">
                SMS
            </button>
            <button type="button"
                    @click="activeTab = 'smtp'"
                    :class="activeTab === 'smtp'
                        ? 'bg-brand-500 text-white shadow-theme-xs'
                        : 'bg-transparent text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800'"
                    class="inline-flex shrink-0 items-center rounded-xl px-4 py-2.5 text-sm font-semibold transition">
                SMTP
            </button>
            <button type="button"
                    @click="activeTab = 'database'"
                    :class="activeTab === 'database'
                        ? 'bg-brand-500 text-white shadow-theme-xs'
                        : 'bg-transparent text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800'"
                    class="inline-flex shrink-0 items-center rounded-xl px-4 py-2.5 text-sm font-semibold transition">
                Database
            </button>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PATCH')

        <div x-show="activeTab === 'brand'" x-cloak class="space-y-6">
            <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900" data-tour="settings-brand-logo">
                <div class="mb-5">
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Logo and app mark</h2>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Upload your company logo for the sidebar, login screen, mobile header, and printed documents. The built-in SAF logo is used until you upload your own.
                    </p>
                </div>

                <div class="rounded-2xl border border-dashed border-gray-200 p-5 dark:border-gray-700">
                    <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                        <div class="flex items-center gap-4">
                            <img src="{{ $logoUrl }}" alt="Company logo" class="h-20 w-auto max-w-[8rem] rounded-2xl border border-gray-200 bg-white object-contain p-2 dark:border-gray-700 dark:bg-gray-900" />
                            <div>
                                <div class="text-sm font-semibold text-gray-900 dark:text-white">
                                    {{ $hasCustomLogo ? 'Custom logo uploaded' : 'Using default SAF logo' }}
                                </div>
                                <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">PNG, JPG, or WebP up to 2MB. Recommended: transparent PNG wordmark or square mark.</div>
                            </div>
                        </div>

                        <x-brand-mark variant="inline" class="rounded-2xl border border-gray-100 bg-gray-50 px-4 py-3 dark:border-gray-800 dark:bg-gray-900/60" />
                    </div>

                    <div class="mt-4">
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Upload logo</label>
                        <input type="file" name="company_logo"
                               accept="image/png,image/jpeg,image/webp"
                               class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 file:mr-3 file:rounded-md file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-brand-700 hover:file:bg-brand-100 dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:file:bg-brand-500/10 dark:file:text-brand-300" />
                    </div>

                    @if($hasCustomLogo)
                        <label class="mt-3 inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                            <input type="checkbox" name="remove_logo" value="1" class="rounded border-gray-300 text-brand-600 focus:ring-brand-500" />
                            Remove uploaded logo and restore the default SAF logo
                        </label>
                    @endif
                </div>
            </section>

            <section
                class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900"
                x-data="{
                    noticeEnabled: @js((bool) old('header_notice_enabled', $settings['header_notice_enabled'])),
                    noticeMessage: @js((string) old('header_notice_message', $settings['header_notice_message'] ?? '')),
                    noticeType: @js((string) old('header_notice_type', $settings['header_notice_type'] ?? 'info')),
                    noticeLabels: { info: 'Notice', warning: 'Heads up', urgent: 'Urgent' },
                }"
            >
                <div class="mb-5">
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Top bar notice</h2>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Show a short message under the header for meetings, month-end reminders, or urgent ops updates. Visible to all logged-in users.
                    </p>
                </div>

                <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="checkbox" name="header_notice_enabled" value="1"
                           x-model="noticeEnabled"
                           class="rounded border-gray-300 text-brand-600 focus:ring-brand-500" />
                    Show notice in the top bar
                </label>

                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Message</label>
                        <input type="text" name="header_notice_message"
                               x-model="noticeMessage"
                               placeholder="e.g. Management meeting today at 4:00 PM — finance team please attend."
                               maxlength="280"
                               class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>

                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Priority</label>
                        <select name="header_notice_type"
                                x-model="noticeType"
                                class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            @foreach(['info' => 'Notice', 'warning' => 'Heads up', 'urgent' => 'Urgent'] as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Optional link</label>
                        <input type="text" name="header_notice_link"
                               value="{{ old('header_notice_link', $settings['header_notice_link']) }}"
                               placeholder="/admin/meetings or https://..."
                               class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                </div>

                <div class="mt-5">
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Preview</p>
                    <div
                        x-show="noticeEnabled && noticeMessage.trim() !== ''"
                        x-cloak
                        class="header-notice header-notice--preview rounded-lg overflow-hidden"
                        :class="'header-notice--' + noticeType"
                    >
                        <div class="header-notice__inner">
                            <span class="header-notice__badge" x-text="noticeLabels[noticeType] || 'Notice'"></span>
                            <p class="header-notice__message" x-text="noticeMessage"></p>
                        </div>
                    </div>
                    <p x-show="!noticeEnabled || noticeMessage.trim() === ''" class="rounded-lg border border-dashed border-gray-200 px-4 py-3 text-xs text-gray-500 dark:border-gray-700 dark:text-gray-400">
                        Enable the notice and enter a message to see the preview.
                    </p>
                </div>
            </section>

            <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900" data-tour="settings-brand-identity">
                <div class="mb-6 flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Names and contact details</h2>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            Choose the short brand label users see in the app, then add the full company details used in formal records.
                        </p>
                    </div>
                </div>

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Brand name</label>
                        <input type="text" name="brand_name" value="{{ old('brand_name', $settings['brand_name']) }}"
                               placeholder="SAF ERP"
                               class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                        <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Used in page titles and documents. The logo is shown on its own in the sidebar and login — no duplicate text beside it.</p>
                    </div>

                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Company name</label>
                        <input type="text" name="company_name" value="{{ old('company_name', $settings['company_name']) }}"
                               class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                        <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Used for formal company references and documents.</p>
                    </div>

                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Company email</label>
                        <input type="email" name="company_email" value="{{ old('company_email', $settings['company_email']) }}"
                               class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>

                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Company phone</label>
                        <input type="text" name="company_phone" value="{{ old('company_phone', $settings['company_phone']) }}"
                               class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>

                    <div class="md:col-span-2">
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Company address</label>
                        <textarea name="company_address" rows="3"
                                  class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white">{{ old('company_address', $settings['company_address']) }}</textarea>
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                <div class="mb-6">
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Invoice payment and signature</h2>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        These lines print in the payment box and under the signature on the customer invoice. Leave the bank lines empty and the invoice shows how that bill was paid instead.
                    </p>
                </div>

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Account name</label>
                        <input type="text" name="company_bank_account_name" value="{{ old('company_bank_account_name', $settings['company_bank_account_name']) }}"
                               class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Account number</label>
                        <input type="text" name="company_bank_account_number" value="{{ old('company_bank_account_number', $settings['company_bank_account_number']) }}"
                               class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Bank name</label>
                        <input type="text" name="company_bank_name" value="{{ old('company_bank_name', $settings['company_bank_name']) }}"
                               class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Branch</label>
                        <input type="text" name="company_bank_branch" value="{{ old('company_bank_branch', $settings['company_bank_branch']) }}"
                               class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Routing number</label>
                        <input type="text" name="company_bank_routing" value="{{ old('company_bank_routing', $settings['company_bank_routing']) }}"
                               class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Signatory name</label>
                        <input type="text" name="invoice_signatory_name" value="{{ old('invoice_signatory_name', $settings['invoice_signatory_name']) }}"
                               class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Signatory title</label>
                        <input type="text" name="invoice_signatory_title" value="{{ old('invoice_signatory_title', $settings['invoice_signatory_title']) }}"
                               placeholder="Managing Director"
                               class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                </div>
            </section>
        </div>

        <div x-show="activeTab === 'colors'" x-cloak class="space-y-6">
            @php
                $themeFields = [
                    'Light' => [
                        ['canvas_color_light', 'Page', 'canvasLight'],
                        ['card_color_light', 'Card', 'cardLight'],
                        ['text_color_light', 'Text', 'textLight'],
                        ['muted_color_light', 'Muted text', 'mutedLight'],
                        ['border_color_light', 'Border', 'borderLight'],
                    ],
                    'Dark' => [
                        ['canvas_color_dark', 'Page', 'canvasDark'],
                        ['card_color_dark', 'Card', 'cardDark'],
                        ['text_color_dark', 'Text', 'textDark'],
                        ['muted_color_dark', 'Muted text', 'mutedDark'],
                        ['border_color_dark', 'Border', 'borderDark'],
                    ],
                    'Brand' => [
                        ['brand_primary_color', 'Primary', 'primary'],
                        ['brand_secondary_color', 'Hover', 'secondary'],
                    ],
                    'Status' => [
                        ['status_success_color', 'Success', 'success'],
                        ['status_warning_color', 'Warning', 'warning'],
                        ['status_danger_color', 'Danger', 'danger'],
                    ],
                ];
            @endphp
            <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                <div class="mb-5 flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Theme</h2>
                        <p class="mt-1 max-w-2xl text-xs text-gray-500 dark:text-gray-400">These colors drive the page, cards, buttons, and status marks in both light and dark. Type sizes stay fixed. Save to apply them across Saf. Printed invoices use the primary color.</p>
                    </div>
                    <button type="button"
                            @click="resetThemeColors()"
                            class="inline-flex shrink-0 items-center rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-700 transition hover:border-brand-400 hover:text-brand-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:border-brand-500 dark:hover:text-brand-300">
                        Reset Saf theme
                    </button>
                </div>

                <div class="space-y-6">
                    @foreach($themeFields as $group => $fields)
                        <div>
                            <h3 class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ $group }}</h3>
                            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                                @foreach($fields as [$name, $label, $model])
                                    <div>
                                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ $label }}</label>
                                        <div class="flex items-center gap-3 rounded-xl border border-gray-200 px-3 py-3 dark:border-gray-700">
                                            <input type="color" name="{{ $name }}" x-model="{{ $model }}" class="h-11 w-14 cursor-pointer rounded-lg border-0 bg-transparent p-0" />
                                            <input type="text" x-model="{{ $model }}" class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm uppercase text-gray-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Default theme</label>
                        <select name="default_theme_mode"
                                class="w-full max-w-md rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            @php $selectedThemeMode = old('default_theme_mode', $settings['default_theme_mode']); @endphp
                            <option value="dark" @selected($selectedThemeMode === 'dark')>Dark</option>
                            <option value="light" @selected($selectedThemeMode === 'light')>Light</option>
                            <option value="system" @selected($selectedThemeMode === 'system')>Follow device</option>
                        </select>
                        <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Used when this browser has not chosen a theme yet.</p>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="rounded-2xl border p-4" :style="{ background: canvasLight, color: textLight, borderColor: borderLight }">
                            <div class="text-xs font-semibold uppercase tracking-wide" :style="{ color: mutedLight }">Light</div>
                            <div class="mt-3 rounded-xl border p-4" :style="{ background: cardLight, color: textLight, borderColor: borderLight }">
                                <div class="text-sm font-semibold">Card title</div>
                                <div class="mt-1 text-xs" :style="{ color: mutedLight }">Caption and hints use muted text.</div>
                                <button type="button" class="mt-3 rounded-lg px-3 py-2 text-xs font-semibold text-white" :style="{ background: primary }">Primary</button>
                            </div>
                        </div>
                        <div class="rounded-2xl border p-4" :style="{ background: canvasDark, color: textDark, borderColor: borderDark }">
                            <div class="text-xs font-semibold uppercase tracking-wide" :style="{ color: mutedDark }">Dark</div>
                            <div class="mt-3 rounded-xl border p-4" :style="{ background: cardDark, color: textDark, borderColor: borderDark }">
                                <div class="text-sm font-semibold">Card title</div>
                                <div class="mt-1 text-xs" :style="{ color: mutedDark }">Caption and hints use muted text.</div>
                                <button type="button" class="mt-3 rounded-lg px-3 py-2 text-xs font-semibold text-white" :style="{ background: primary }">Primary</button>
                            </div>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2 text-xs font-semibold text-white">
                        <span class="rounded-full px-3 py-1" :style="{ background: success }">Success</span>
                        <span class="rounded-full px-3 py-1" :style="{ background: warning }">Warning</span>
                        <span class="rounded-full px-3 py-1" :style="{ background: danger }">Danger</span>
                    </div>
                </div>
            </section>
        </div>

        <div x-show="activeTab === 'currency'" x-cloak class="grid gap-6 xl:grid-cols-1">
            <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                <div class="mb-5">
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Currency defaults</h2>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">These values are used when reports and accounting screens need a default currency format.</p>
                </div>

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Currency code</label>
                        <select name="currency_code"
                                x-model="currencyCode"
                                @change="syncCurrencySymbol()"
                                class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            @php $selectedCurrencyCode = old('currency_code', $settings['currency_code']); @endphp
                            @foreach($currencyOptions as $currency)
                                <option value="{{ $currency['code'] }}" {{ $selectedCurrencyCode === $currency['code'] ? 'selected' : '' }}>
                                    {{ $currency['label'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Currency symbol</label>
                        <select name="currency_symbol"
                                x-model="currencySymbol"
                                class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            @php $selectedCurrencySymbol = old('currency_symbol', $settings['currency_symbol']); @endphp
                            @foreach($currencySymbolOptions as $option)
                                <option value="{{ $option['symbol'] }}" {{ $selectedCurrencySymbol === $option['symbol'] ? 'selected' : '' }}>
                                    {{ $option['symbol'] }} · {{ $option['code'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </section>
        </div>

        <div x-show="activeTab === 'sms'" x-cloak class="space-y-6">
            <div class="grid gap-6 xl:grid-cols-1">
            <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                <div class="mb-5">
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-white">SMS gateway</h2>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Add provider details only if you use SMS alerts or OTP-style communication.</p>
                </div>

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Provider name</label>
                        <input type="text" name="sms_provider" value="{{ old('sms_provider', $settings['sms_provider']) }}"
                               class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Sender ID</label>
                        <input type="text" name="sms_sender_id" value="{{ old('sms_sender_id', $settings['sms_sender_id']) }}"
                               class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Base URL</label>
                        <input type="text" name="sms_base_url" value="{{ old('sms_base_url', $settings['sms_base_url']) }}"
                               class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">API key</label>
                        <input type="text" name="sms_api_key" value="{{ old('sms_api_key', $settings['sms_api_key']) }}"
                               class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">API secret</label>
                        <input type="password" name="sms_api_secret" value="{{ old('sms_api_secret', $settings['sms_api_secret']) }}"
                               class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                </div>
            </section>
            </div>
        </div>

        <div x-show="activeTab === 'smtp'" x-cloak class="space-y-6">
            <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
            <div class="mb-5">
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white">SMTP email</h2>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Configure the outgoing mail server used for notifications, password emails, and system mail.</p>
            </div>

            <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                <div>
                    <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">SMTP host</label>
                    <input type="text" name="smtp_host" value="{{ old('smtp_host', $settings['smtp_host']) }}"
                           class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">SMTP port</label>
                    <input type="number" name="smtp_port" value="{{ old('smtp_port', $settings['smtp_port']) }}"
                           class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Encryption</label>
                    <select name="smtp_encryption"
                            class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <option value="">No encryption</option>
                        <option value="tls" @selected(old('smtp_encryption', $settings['smtp_encryption']) === 'tls')>TLS</option>
                        <option value="ssl" @selected(old('smtp_encryption', $settings['smtp_encryption']) === 'ssl')>SSL</option>
                    </select>
                </div>
                <div>
                    <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">SMTP username</label>
                    <input type="text" name="smtp_username" value="{{ old('smtp_username', $settings['smtp_username']) }}"
                           class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">SMTP password</label>
                    <input type="password" name="smtp_password" value="{{ old('smtp_password', $settings['smtp_password']) }}"
                           class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Mail from address</label>
                    <input type="email" name="mail_from_address" value="{{ old('mail_from_address', $settings['mail_from_address']) }}"
                           class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div class="md:col-span-2 xl:col-span-1">
                    <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Mail from name</label>
                    <input type="text" name="mail_from_name" value="{{ old('mail_from_name', $settings['mail_from_name']) }}"
                           class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
            </div>
            </section>
        </div>

        <div x-show="activeTab !== 'database'" x-cloak class="flex items-center justify-end gap-3">
            <p class="mr-auto text-xs text-gray-500 dark:text-gray-400">Review all sections, then save once at the end.</p>
            <button type="submit"
                    class="inline-flex items-center rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-semibold text-white shadow-theme-xs hover:bg-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/40">
                Save settings
            </button>
        </div>
    </form>

    <section x-show="activeTab === 'database'" x-cloak class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Database backup, import, and restore</h2>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    Export SQL snapshots, import dumps from another server, download them, or restore when you need to roll back.
                </p>
            </div>

            <form method="POST" action="{{ route('admin.settings.backups.create') }}">
                @csrf
                <button type="submit"
                        class="inline-flex items-center rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-theme-xs hover:bg-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/40">
                    Create backup
                </button>
            </form>
        </div>

        <div class="mt-5 rounded-2xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-900 dark:border-brand-500/20 dark:bg-brand-500/10 dark:text-brand-100">
            <div class="font-semibold">Automatic backups</div>
            <p class="mt-1">{{ $backupSchedule['label'] }} · keep {{ $backupSchedule['retention_days'] }} days</p>
            <p class="mt-2 text-xs text-brand-800/80 dark:text-brand-200/80">
                Standard for ERP production: <strong>daily</strong> at night (default 02:00). Weekly is fine for staging/dev.
                Requires server cron: <code class="rounded bg-white/70 px-1 py-0.5 dark:bg-gray-900/50">* * * * * php artisan schedule:run</code>
            </p>
        </div>

        <div class="mt-5 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-200">
            Restoring a backup replaces the entire database. Import saves the file first; use restore only when you intentionally want to roll back.
            @unless(app()->environment(['local', 'testing']))
                <span class="mt-2 block font-semibold">Restore is disabled in production — you can still import and download SQL files here.</span>
            @endunless
        </div>

        <div class="mt-6 rounded-2xl border border-gray-200 bg-gray-50 p-5 dark:border-gray-800 dark:bg-gray-950/40">
            <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Import SQL file</h3>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                Upload a <code class="rounded bg-white px-1 py-0.5 text-[11px] dark:bg-gray-900">.sql</code> dump from your computer or another server (max 500 MB).
            </p>

            <form method="POST" action="{{ route('admin.settings.backups.import') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label for="backup_file" class="erp-label">SQL dump file</label>
                    <input type="file" name="backup_file" id="backup_file" accept=".sql,text/plain" required
                           class="mt-1.5 block w-full text-sm text-gray-600 file:mr-4 file:rounded-lg file:border-0 file:bg-brand-500 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-brand-600 dark:text-gray-300">
                    @error('backup_file')
                        <p class="mt-1 text-xs text-error-600">{{ $message }}</p>
                    @enderror
                </div>

                @if(app()->environment(['local', 'testing']))
                    <label class="flex items-start gap-3 text-sm text-gray-700 dark:text-gray-300">
                        <input type="checkbox" name="restore_after_import" value="1" class="mt-1 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-600"
                               @checked(old('restore_after_import'))>
                        <span>
                            <span class="font-medium text-gray-900 dark:text-white">Restore database immediately after import</span>
                            <span class="mt-1 block text-xs text-gray-500 dark:text-gray-400">Overwrites all current data. A safety backup is created first.</span>
                        </span>
                    </label>
                    <label class="flex items-start gap-3 text-sm text-gray-700 dark:text-gray-300">
                        <input type="checkbox" name="confirm_restore" value="1" class="mt-1 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-600"
                               @checked(old('confirm_restore'))>
                        <span>I understand this will replace the live database if restore is checked above.</span>
                    </label>
                @endif

                <button type="submit"
                        class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 shadow-theme-xs hover:border-brand-400 hover:text-brand-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:border-brand-500 dark:hover:text-brand-300">
                    Import SQL file
                </button>
            </form>
        </div>

        <div class="mt-6 overflow-hidden rounded-2xl border border-gray-200 dark:border-gray-800">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-800">
                    <thead class="bg-gray-50 dark:bg-gray-950/60">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold text-gray-500 dark:text-gray-400">Backup file</th>
                            <th class="px-4 py-3 text-left font-semibold text-gray-500 dark:text-gray-400">Created</th>
                            <th class="px-4 py-3 text-left font-semibold text-gray-500 dark:text-gray-400">Size</th>
                            <th class="px-4 py-3 text-right font-semibold text-gray-500 dark:text-gray-400">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-800 dark:bg-gray-900">
                        @forelse($backups as $backup)
                            <tr>
                                <td class="px-4 py-4 align-top">
                                    <div class="font-medium text-gray-900 dark:text-white">{{ $backup['filename'] }}</div>
                                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                        @if(str_starts_with($backup['filename'], 'imported-'))
                                            Imported SQL snapshot.
                                        @else
                                            SQL snapshot stored on this server.
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-4 align-top text-gray-600 dark:text-gray-300">
                                    {{ $backup['last_modified_at']->format('d M Y, h:i A') }}
                                </td>
                                <td class="px-4 py-4 align-top text-gray-600 dark:text-gray-300">
                                    {{ $backup['size_label'] }}
                                </td>
                                <td class="px-4 py-4 align-top">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('admin.settings.backups.download', ['filename' => $backup['filename']]) }}"
                                           class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-700 hover:border-brand-400 hover:text-brand-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:border-brand-500 dark:hover:text-brand-300">
                                            Download
                                        </a>
                                        @if(app()->environment(['local', 'testing']))
                                        <form method="POST" action="{{ route('admin.settings.backups.restore') }}"
                                              onsubmit="return confirm('Restore this backup and overwrite the current database?');">
                                            @csrf
                                            <input type="hidden" name="filename" value="{{ $backup['filename'] }}">
                                            <input type="hidden" name="confirm_restore" value="1">
                                            <button type="submit"
                                                    class="inline-flex items-center rounded-lg border border-error-200 bg-error-50 px-3 py-2 text-xs font-semibold text-error-700 hover:bg-error-100 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">
                                                Restore
                                            </button>
                                        </form>
                                        @endif
                                        <form method="POST" action="{{ route('admin.settings.backups.delete') }}"
                                              onsubmit="return confirm('Delete this backup file permanently?');">
                                            @csrf
                                            <input type="hidden" name="filename" value="{{ $backup['filename'] }}">
                                            <input type="hidden" name="confirm_delete" value="1">
                                            <button type="submit"
                                                    class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-600 hover:border-error-300 hover:text-error-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                    No database backups have been created yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
@endsection
