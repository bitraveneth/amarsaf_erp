<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\SystemSettings;
use App\Http\Controllers\Controller;
use App\Support\DatabaseBackupManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class SystemSettingController extends Controller
{
    public function index(DatabaseBackupManager $backupManager)
    {
        return view('admin.settings.index', [
            'settings' => [
                'app_name' => config('app.name'),
                'brand_name' => SystemSettings::get('brand_name'),
                'company_name' => SystemSettings::get('company_name'),
                'company_email' => SystemSettings::get('company_email'),
                'company_phone' => SystemSettings::get('company_phone'),
                'company_address' => SystemSettings::get('company_address'),
                'company_bank_account_name' => SystemSettings::get('company_bank_account_name'),
                'company_bank_account_number' => SystemSettings::get('company_bank_account_number'),
                'company_bank_name' => SystemSettings::get('company_bank_name'),
                'company_bank_branch' => SystemSettings::get('company_bank_branch'),
                'company_bank_routing' => SystemSettings::get('company_bank_routing'),
                'invoice_signatory_name' => SystemSettings::get('invoice_signatory_name'),
                'invoice_signatory_title' => SystemSettings::get('invoice_signatory_title'),
                'currency_code' => SystemSettings::get('currency_code', config('app.currency', 'BDT')),
                'currency_symbol' => SystemSettings::get('currency_symbol', '৳'),
                'brand_primary_color' => SystemSettings::sanitizeHexColor(SystemSettings::get('brand_primary_color')) ?? '#5F4BFF',
                'brand_secondary_color' => SystemSettings::sanitizeHexColor(SystemSettings::get('brand_secondary_color')) ?? '#4D39E6',
                'text_color_light' => SystemSettings::sanitizeHexColor(SystemSettings::get('text_color_light')) ?? SystemSettings::defaultTextColorLight(),
                'text_color_dark' => SystemSettings::sanitizeHexColor(SystemSettings::get('text_color_dark')) ?? SystemSettings::defaultTextColorDark(),
                'default_theme_mode' => SystemSettings::defaultThemeMode(),
                ...collect(SystemSettings::appearanceDefaults())
                    ->mapWithKeys(fn ($default, $key) => [$key => SystemSettings::appearanceColor($key)])
                    ->all(),
                'smtp_host' => SystemSettings::get('smtp_host', config('mail.mailers.smtp.host')),
                'smtp_port' => SystemSettings::get('smtp_port', config('mail.mailers.smtp.port')),
                'smtp_encryption' => SystemSettings::get('smtp_encryption', config('mail.mailers.smtp.encryption')),
                'smtp_username' => SystemSettings::get('smtp_username', config('mail.mailers.smtp.username')),
                'smtp_password' => SystemSettings::get('smtp_password', config('mail.mailers.smtp.password')),
                'mail_from_address' => SystemSettings::get('mail_from_address', config('mail.from.address')),
                'mail_from_name' => SystemSettings::get('mail_from_name', config('mail.from.name')),
                'sms_provider' => SystemSettings::get('sms_provider'),
                'sms_base_url' => SystemSettings::get('sms_base_url'),
                'sms_api_key' => SystemSettings::get('sms_api_key'),
                'sms_api_secret' => SystemSettings::get('sms_api_secret'),
                'sms_sender_id' => SystemSettings::get('sms_sender_id'),
                'header_notice_enabled' => SystemSettings::get('header_notice_enabled') === '1',
                'header_notice_message' => SystemSettings::get('header_notice_message'),
                'header_notice_type' => SystemSettings::get('header_notice_type', 'info'),
                'header_notice_link' => SystemSettings::get('header_notice_link'),
            ],
            'logoUrl' => SystemSettings::logoUrl(),
            'uploadedLogoUrl' => SystemSettings::uploadedLogoUrl(),
            'hasCustomLogo' => SystemSettings::hasCustomLogo(),
            'defaultLogoUrl' => SystemSettings::defaultLogoUrl(),
            'brandThemeVariables' => SystemSettings::brandThemeVariables(),
            'defaultThemeColors' => [
                'primary' => SystemSettings::defaultBrandPrimary(),
                'secondary' => SystemSettings::defaultBrandSecondary(),
                'textLight' => SystemSettings::defaultTextColorLight(),
                'textDark' => SystemSettings::defaultTextColorDark(),
                ...SystemSettings::appearanceDefaults(),
            ],
            'backups' => $backupManager->list(),
            'backupSchedule' => DatabaseBackupManager::scheduleSummary(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'brand_name' => 'nullable|string|max:120',
            'company_name' => 'nullable|string|max:120',
            'company_email' => 'nullable|email|max:120',
            'company_phone' => 'nullable|string|max:40',
            'company_address' => 'nullable|string|max:500',
            'company_bank_account_name' => 'nullable|string|max:160',
            'company_bank_account_number' => 'nullable|string|max:80',
            'company_bank_name' => 'nullable|string|max:160',
            'company_bank_branch' => 'nullable|string|max:160',
            'company_bank_routing' => 'nullable|string|max:40',
            'invoice_signatory_name' => 'nullable|string|max:160',
            'invoice_signatory_title' => 'nullable|string|max:160',
            'currency_code' => 'required|string|max:10',
            'currency_symbol' => 'nullable|string|max:10',
            'brand_primary_color' => ['required', 'regex:/^#?[0-9a-fA-F]{6}$/'],
            'brand_secondary_color' => ['required', 'regex:/^#?[0-9a-fA-F]{6}$/'],
            'text_color_light' => ['required', 'regex:/^#?[0-9a-fA-F]{6}$/'],
            'text_color_dark' => ['required', 'regex:/^#?[0-9a-fA-F]{6}$/'],
            ...collect(SystemSettings::appearanceDefaults())
                ->mapWithKeys(fn ($default, $key) => [$key => ['required', 'regex:/^#?[0-9a-fA-F]{6}$/']])
                ->all(),
            'default_theme_mode' => 'required|in:dark,light,system',
            'smtp_host' => 'nullable|string|max:255',
            'smtp_port' => 'nullable|integer|min:1|max:65535',
            'smtp_encryption' => 'nullable|in:tls,ssl',
            'smtp_username' => 'nullable|string|max:255',
            'smtp_password' => 'nullable|string|max:255',
            'mail_from_address' => 'nullable|email|max:120',
            'mail_from_name' => 'nullable|string|max:120',
            'sms_provider' => 'nullable|string|max:120',
            'sms_base_url' => 'nullable|string|max:255',
            'sms_api_key' => 'nullable|string|max:255',
            'sms_api_secret' => 'nullable|string|max:255',
            'sms_sender_id' => 'nullable|string|max:120',
            'company_logo' => 'nullable|image|max:2048',
            'remove_logo' => 'nullable|boolean',
            'header_notice_enabled' => 'nullable|boolean',
            'header_notice_message' => 'nullable|string|max:280',
            'header_notice_type' => 'nullable|in:info,warning,urgent',
            'header_notice_link' => 'nullable|string|max:500',
        ]);

        $settings = [];

        foreach ([
            'brand_name',
            'company_name',
            'company_email',
            'company_phone',
            'company_address',
            'company_bank_account_name',
            'company_bank_account_number',
            'company_bank_name',
            'company_bank_branch',
            'company_bank_routing',
            'invoice_signatory_name',
            'invoice_signatory_title',
            'currency_code',
            'currency_symbol',
            'brand_primary_color',
            'brand_secondary_color',
            'text_color_light',
            'text_color_dark',
            'default_theme_mode',
            ...array_keys(SystemSettings::appearanceDefaults()),
            'smtp_host',
            'smtp_port',
            'smtp_encryption',
            'smtp_username',
            'smtp_password',
            'mail_from_address',
            'mail_from_name',
            'sms_provider',
            'sms_base_url',
            'sms_api_key',
            'sms_api_secret',
            'sms_sender_id',
        ] as $key) {
            $value = $data[$key] ?? null;
            $settings[$key] = is_string($value) ? trim($value) : $value;
        }

        foreach (array_merge(
            ['brand_primary_color', 'brand_secondary_color', 'text_color_light', 'text_color_dark'],
            array_keys(SystemSettings::appearanceDefaults())
        ) as $colorKey) {
            $settings[$colorKey] = SystemSettings::sanitizeHexColor($settings[$colorKey] ?? null);
        }

        SystemSettings::forget(['app_name']);

        $existingLogoPath = SystemSettings::get('company_logo_path');

        if ($request->boolean('remove_logo') && $existingLogoPath) {
            Storage::disk('public')->delete($existingLogoPath);
            SystemSettings::forget(['company_logo_path']);
        }

        if ($request->hasFile('company_logo')) {
            if ($existingLogoPath) {
                Storage::disk('public')->delete($existingLogoPath);
            }

            $settings['company_logo_path'] = $request->file('company_logo')->store('system-settings', 'public');
        }

        $settings['header_notice_enabled'] = $request->boolean('header_notice_enabled') ? '1' : '0';
        $settings['header_notice_message'] = trim((string) ($data['header_notice_message'] ?? ''));
        $settings['header_notice_type'] = $data['header_notice_type'] ?? 'info';
        $settings['header_notice_link'] = trim((string) ($data['header_notice_link'] ?? ''));

        SystemSettings::putMany($settings);

        return redirect()
            ->route('admin.settings.index')
            ->with('status', 'System settings updated.');
    }

    public function createBackup(DatabaseBackupManager $backupManager)
    {
        try {
            $filename = $backupManager->create();
        } catch (RuntimeException $exception) {
            return redirect()
                ->route('admin.settings.index', ['tab' => 'database'])
                ->withErrors(['backup' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.settings.index', ['tab' => 'database'])
            ->with('status', "Database backup created: {$filename}");
    }

    public function downloadBackup(string $filename, DatabaseBackupManager $backupManager)
    {
        $path = $backupManager->relativePath($filename);

        if (! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->download($path, basename($filename));
    }

    public function importBackup(Request $request, DatabaseBackupManager $backupManager)
    {
        $data = $request->validate([
            'backup_file' => 'required|file|max:512000',
            'restore_after_import' => 'sometimes|accepted',
            'confirm_restore' => 'required_if:restore_after_import,1|accepted',
        ]);

        $restoreAfterImport = $request->boolean('restore_after_import');
        $safetyBackup = null;

        try {
            $filename = $backupManager->storeUpload($request->file('backup_file'));

            if (! $restoreAfterImport) {
                return redirect()
                    ->route('admin.settings.index', ['tab' => 'database'])
                    ->with('status', "SQL file imported and saved as {$filename}. You can restore it from the list below when ready.");
            }

            $safetyBackup = $backupManager->create();
            $backupManager->restore($filename);
        } catch (RuntimeException $exception) {
            if ($safetyBackup) {
                try {
                    $backupManager->restore($safetyBackup);
                } catch (RuntimeException $rollbackException) {
                    return redirect()
                        ->route('admin.settings.index', ['tab' => 'database'])
                        ->withErrors([
                            'backup' => $exception->getMessage().' Automatic rollback also failed. Safety backup: '.$safetyBackup,
                        ]);
                }
            }

            return redirect()
                ->route('admin.settings.index', ['tab' => 'database'])
                ->withErrors(['backup' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.settings.index', ['tab' => 'database'])
            ->with('status', "Imported {$filename} and restored the database. A pre-restore safety backup was created as {$safetyBackup}.");
    }

    public function deleteBackup(Request $request, DatabaseBackupManager $backupManager)
    {
        $data = $request->validate([
            'filename' => 'required|string',
            'confirm_delete' => 'required|accepted',
        ]);

        try {
            $backupManager->delete($data['filename']);
        } catch (RuntimeException $exception) {
            return redirect()
                ->route('admin.settings.index', ['tab' => 'database'])
                ->withErrors(['backup' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.settings.index', ['tab' => 'database'])
            ->with('status', 'Backup deleted: '.basename($data['filename']));
    }

    public function restoreBackup(Request $request, DatabaseBackupManager $backupManager)
    {
        $data = $request->validate([
            'filename' => 'required|string',
            'confirm_restore' => 'required|accepted',
        ]);

        $safetyBackup = null;

        try {
            $safetyBackup = $backupManager->create();
            $backupManager->restore($data['filename']);
        } catch (RuntimeException $exception) {
            if ($safetyBackup) {
                try {
                    $backupManager->restore($safetyBackup);
                } catch (RuntimeException $rollbackException) {
                    return redirect()
                        ->route('admin.settings.index', ['tab' => 'database'])
                        ->withErrors([
                            'backup' => $exception->getMessage().' Automatic rollback also failed. Safety backup: '.$safetyBackup,
                        ]);
                }
            }

            return redirect()
                ->route('admin.settings.index', ['tab' => 'database'])
                ->withErrors(['backup' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.settings.index', ['tab' => 'database'])
            ->with('status', 'Database restored from backup. A pre-restore safety backup was created as '.$safetyBackup.'.');
    }
}
