<?php

namespace App\Helpers;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SystemSettings
{
    protected static ?array $cache = null;

    protected static string $defaultBrandPrimary = '#5F4BFF';

    protected static string $defaultBrandSecondary = '#4D39E6';

    protected static string $defaultTextColorLight = '#0E0F14';

    protected static string $defaultTextColorDark = '#F3F4F6';

    /**
     * Surfaces and status colors. Brand and text colors stay on their own keys.
     *
     * @var array<string, string>
     */
    protected static array $appearanceDefaults = [
        'canvas_color_light' => '#FAF7F2',
        'card_color_light' => '#FFFFFF',
        'muted_color_light' => '#64748B',
        'border_color_light' => '#E2E8F0',
        'canvas_color_dark' => '#1C2230',
        'card_color_dark' => '#252C3C',
        'muted_color_dark' => '#9AA6BA',
        'border_color_dark' => '#3E4A60',
        'status_success_color' => '#22B573',
        'status_warning_color' => '#FF8A24',
        'status_danger_color' => '#EF4444',
    ];

    protected static array $encryptedKeys = [
        'smtp_password',
        'sms_api_key',
        'sms_api_secret',
    ];

    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        try {
            if (! Schema::hasTable('system_settings')) {
                return self::$cache = [];
            }
        } catch (Throwable $e) {
            return self::$cache = [];
        }

        $settings = SystemSetting::query()
            ->pluck('value', 'key')
            ->mapWithKeys(fn ($value, $key) => [$key => self::decodeValue($key, $value)])
            ->all();

        return self::$cache = $settings;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $settings = self::all();

        if (! array_key_exists($key, $settings)) {
            return $default;
        }

        $value = $settings[$key];

        return $value === null || $value === '' ? $default : $value;
    }

    public static function putMany(array $values): void
    {
        if (empty($values)) {
            return;
        }

        $timestamp = now();
        $payload = [];

        foreach ($values as $key => $value) {
            $payload[] = [
                'key' => $key,
                'value' => self::encodeValue($key, $value),
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];
        }

        SystemSetting::query()->upsert($payload, ['key'], ['value', 'updated_at']);
        self::flush();
    }

    public static function forget(array $keys): void
    {
        if (empty($keys)) {
            return;
        }

        SystemSetting::query()->whereIn('key', $keys)->delete();
        self::flush();
    }

    public static function flush(): void
    {
        self::$cache = null;
    }

    public static function defaultLogoAsset(): string
    {
        return 'images/brand/saf-logo.png';
    }

    public static function defaultLogoUrl(): string
    {
        return asset(self::defaultLogoAsset());
    }

    public static function uploadedLogoUrl(): ?string
    {
        $path = self::get('company_logo_path');

        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        return Storage::disk('public')->url($path);
    }

    public static function hasCustomLogo(): bool
    {
        return self::uploadedLogoUrl() !== null;
    }

    public static function logoUrl(): string
    {
        return self::uploadedLogoUrl() ?? self::defaultLogoUrl();
    }

    /**
     * @return array{title: string, tagline: ?string, full: string}
     */
    public static function brandDisplay(?string $name = null): array
    {
        $full = is_string($name) && trim($name) !== ''
            ? trim($name)
            : self::brandName();

        $parts = preg_split('/\s+/', $full, 2) ?: [];
        $title = trim((string) ($parts[0] ?? $full));
        $tagline = isset($parts[1]) ? trim($parts[1]) : null;

        if ($tagline === null || $tagline === '' || mb_strlen($tagline) > 16) {
            return [
                'title' => $full,
                'tagline' => null,
                'full' => $full,
            ];
        }

        return [
            'title' => $title,
            'tagline' => $tagline,
            'full' => $full,
        ];
    }

    public static function defaultBrandPrimary(): string
    {
        return strtoupper(self::$defaultBrandPrimary);
    }

    public static function defaultBrandSecondary(): string
    {
        return strtoupper(self::$defaultBrandSecondary);
    }

    public static function defaultTextColorLight(): string
    {
        return strtoupper(self::$defaultTextColorLight);
    }

    public static function defaultTextColorDark(): string
    {
        return strtoupper(self::$defaultTextColorDark);
    }

    /**
     * @return array<string, string>
     */
    public static function appearanceDefaults(): array
    {
        return self::$appearanceDefaults;
    }

    public static function appearanceColor(string $key): string
    {
        $fallback = self::$appearanceDefaults[$key] ?? '#000000';

        return self::sanitizeHexColor(self::get($key)) ?? $fallback;
    }

    public static function brandThemeCss(): string
    {
        $light = self::brandThemeVariables();
        $light['--color-canvas'] = self::appearanceColor('canvas_color_light');
        $light['--erp-card'] = self::appearanceColor('card_color_light');
        $light['--erp-text'] = self::sanitizeHexColor(self::get('text_color_light')) ?? self::$defaultTextColorLight;
        $light['--erp-muted'] = self::appearanceColor('muted_color_light');
        $light['--erp-border'] = self::appearanceColor('border_color_light');
        $light = array_merge($light, self::statusScale('success', self::appearanceColor('status_success_color')));
        $light = array_merge($light, self::statusScale('warning', self::appearanceColor('status_warning_color')));
        $light = array_merge($light, self::statusScale('error', self::appearanceColor('status_danger_color')));
        $light['--color-orange-500'] = $light['--color-warning-500'];
        $light['--color-urgency'] = $light['--color-warning-500'];
        $light['--color-danger'] = $light['--color-error-500'];
        $light['--color-accent-green'] = $light['--color-success-500'];
        $light['--erp-success'] = $light['--color-success-500'];
        $light['--erp-warning'] = $light['--color-warning-500'];
        $light['--erp-danger'] = $light['--color-error-500'];

        $darkCanvas = self::appearanceColor('canvas_color_dark');
        $darkCard = self::appearanceColor('card_color_dark');
        $darkBorder = self::appearanceColor('border_color_dark');
        $dark = [
            '--color-canvas' => $darkCanvas,
            '--color-canvas-dark' => $darkCanvas,
            '--erp-card' => $darkCard,
            '--erp-text' => self::sanitizeHexColor(self::get('text_color_dark')) ?? self::$defaultTextColorDark,
            '--erp-muted' => self::appearanceColor('muted_color_dark'),
            '--erp-border' => $darkBorder,
            '--color-gray-950' => $darkCanvas,
            '--color-gray-900' => $darkCard,
            '--color-gray-800' => self::mixWithWhite($darkCard, 0.06),
            '--color-gray-700' => $darkBorder,
            '--color-gray-dark' => $darkCard,
        ];

        return self::cssVariableBlock(':root', $light)."\n".self::cssVariableBlock('html.dark', $dark);
    }

    public static function defaultThemeMode(): string
    {
        $themeMode = self::get('default_theme_mode', 'dark');

        return in_array($themeMode, ['dark', 'light', 'system'], true) ? $themeMode : 'dark';
    }

    public static function appName(): string
    {
        $name = config('app.name', 'ERP');

        return is_string($name) && trim($name) !== '' ? trim($name) : 'ERP';
    }

    public static function brandName(?string $fallback = null): string
    {
        $fallback = is_string($fallback) && trim($fallback) !== ''
            ? trim($fallback)
            : self::appName();

        $brandName = self::get('brand_name');

        if (is_string($brandName) && trim($brandName) !== '') {
            return trim($brandName);
        }

        $companyName = self::get('company_name');

        if (is_string($companyName) && trim($companyName) !== '') {
            return trim($companyName);
        }

        return $fallback;
    }

    public static function configuredLegalName(): ?string
    {
        $companyName = self::get('company_name');

        if (! is_string($companyName)) {
            return null;
        }

        $companyName = trim($companyName);

        if ($companyName === '' || strcasecmp($companyName, self::appName()) === 0) {
            return null;
        }

        return $companyName;
    }

    public static function legalCompanyName(?string $fallback = null): string
    {
        $fallback = is_string($fallback) && trim($fallback) !== ''
            ? trim($fallback)
            : self::appName();

        $companyName = self::get('company_name');

        if (is_string($companyName) && trim($companyName) !== '') {
            return trim($companyName);
        }

        return self::brandName($fallback);
    }

    public static function initials(?string $label = null, int $limit = 2): string
    {
        $label = is_string($label) && trim($label) !== ''
            ? trim($label)
            : self::brandName();

        $parts = preg_split('/[^A-Za-z0-9]+/', $label, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $seed = collect($parts)->map(fn ($part) => mb_substr($part, 0, 1))->implode('');
        $source = $seed !== '' ? $seed : $label;

        return strtoupper(mb_substr($source, 0, max(1, $limit)));
    }

    public static function brandThemeVariables(): array
    {
        $primary = self::sanitizeHexColor(self::get('brand_primary_color'))
            ?? self::$defaultBrandPrimary;
        $secondary = self::sanitizeHexColor(self::get('brand_secondary_color'))
            ?? self::$defaultBrandSecondary;
        $textLight = self::sanitizeHexColor(self::get('text_color_light'))
            ?? self::$defaultTextColorLight;
        $textDark = self::sanitizeHexColor(self::get('text_color_dark'))
            ?? self::$defaultTextColorDark;

        return [
            '--color-brand-25' => self::mixWithWhite($primary, 0.95),
            '--color-brand-50' => self::mixWithWhite($primary, 0.92),
            '--color-brand-100' => self::mixWithWhite($primary, 0.84),
            '--color-brand-200' => self::mixWithWhite($primary, 0.72),
            '--color-brand-300' => self::mixWithWhite($primary, 0.52),
            '--color-brand-400' => self::mixWithWhite($primary, 0.28),
            '--color-brand-500' => $primary,
            '--color-brand-600' => $secondary,
            '--color-brand-700' => self::mixWithBlack($secondary, 0.12),
            '--color-brand-800' => self::mixWithBlack($secondary, 0.28),
            '--color-brand-900' => self::mixWithBlack($secondary, 0.44),
            '--color-brand-950' => self::mixWithBlack($secondary, 0.70),
            '--color-app-text-light' => $textLight,
            '--color-app-text-dark' => $textDark,
            '--shadow-focus-ring' => '0px 0px 0px 4px '.self::rgba($primary, 0.16),
        ];
    }

    public static function sanitizeHexColor(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        if ($value === '') {
            return null;
        }

        if (! preg_match('/^#?[0-9a-fA-F]{6}$/', $value)) {
            return null;
        }

        return '#'.ltrim(strtoupper($value), '#');
    }

    protected static function encodeValue(string $key, mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $value = (string) $value;

        if (in_array($key, self::$encryptedKeys, true)) {
            return Crypt::encryptString($value);
        }

        return $value;
    }

    protected static function decodeValue(string $key, mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! in_array($key, self::$encryptedKeys, true)) {
            return $value;
        }

        try {
            return Crypt::decryptString($value);
        } catch (Throwable $e) {
            return $value;
        }
    }

    /**
     * @return array<string, string>
     */
    protected static function statusScale(string $name, string $color): array
    {
        return [
            '--color-'.$name.'-400' => self::mixWithWhite($color, 0.18),
            '--color-'.$name.'-500' => $color,
            '--color-'.$name.'-600' => self::mixWithBlack($color, 0.14),
            '--erp-'.$name => $color,
        ];
    }

    /**
     * @param  array<string, string>  $variables
     */
    protected static function cssVariableBlock(string $selector, array $variables): string
    {
        $lines = [];

        foreach ($variables as $name => $value) {
            if (! is_string($name) || ! preg_match('/^--[a-z0-9-]+$/', $name)) {
                continue;
            }

            $safe = self::sanitizeThemeValue($value);
            if ($safe === null) {
                continue;
            }

            $lines[] = $name.':'.$safe.';';
        }

        return $selector.'{'.implode('', $lines).'}';
    }

    protected static function sanitizeThemeValue(string $value): ?string
    {
        $value = trim($value);

        if (preg_match('/^#[0-9A-F]{6}$/', $value)) {
            return $value;
        }

        if (preg_match('/^rgba\(\d{1,3}, \d{1,3}, \d{1,3}, \d(?:\.\d+)?\)$/', $value)) {
            return $value;
        }

        if (preg_match('/^0px 0px 0px 4px rgba\(\d{1,3}, \d{1,3}, \d{1,3}, \d(?:\.\d+)?\)$/', $value)) {
            return $value;
        }

        return null;
    }

    protected static function mixWithWhite(string $hex, float $ratio): string
    {
        return self::mixColors($hex, '#FFFFFF', $ratio);
    }

    protected static function mixWithBlack(string $hex, float $ratio): string
    {
        return self::mixColors($hex, '#000000', $ratio);
    }

    protected static function mixColors(string $first, string $second, float $ratio): string
    {
        $ratio = max(0, min(1, $ratio));

        [$r1, $g1, $b1] = self::hexToRgb($first);
        [$r2, $g2, $b2] = self::hexToRgb($second);

        $red = (int) round($r1 + (($r2 - $r1) * $ratio));
        $green = (int) round($g1 + (($g2 - $g1) * $ratio));
        $blue = (int) round($b1 + (($b2 - $b1) * $ratio));

        return sprintf('#%02X%02X%02X', $red, $green, $blue);
    }

    protected static function rgba(string $hex, float $alpha): string
    {
        [$red, $green, $blue] = self::hexToRgb($hex);
        $alpha = max(0, min(1, $alpha));

        return sprintf('rgba(%d, %d, %d, %.2f)', $red, $green, $blue, $alpha);
    }

    protected static function hexToRgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ];
    }

    /**
     * @return array{message: string, type: string, label: string, link: ?string}|null
     */
    public static function headerNotice(): ?array
    {
        if (self::get('header_notice_enabled') !== '1') {
            return null;
        }

        $message = trim((string) self::get('header_notice_message', ''));
        if ($message === '') {
            return null;
        }

        $type = (string) self::get('header_notice_type', 'info');
        if (! in_array($type, ['info', 'warning', 'urgent'], true)) {
            $type = 'info';
        }

        $labels = app()->getLocale() === 'bn'
            ? [
                'info' => 'নোটিশ',
                'warning' => 'সতর্কতা',
                'urgent' => 'জরুরি',
            ]
            : [
                'info' => 'Notice',
                'warning' => 'Heads up',
                'urgent' => 'Urgent',
            ];

        $link = trim((string) self::get('header_notice_link', ''));

        return [
            'message' => $message,
            'type' => $type,
            'label' => $labels[$type],
            'link' => $link !== '' ? $link : null,
        ];
    }
}
