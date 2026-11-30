<?php

use App\Models\Account;
use App\Services\Accounting\AccountPathService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('accounts')) {
            return;
        }

        $account = Account::query()->where('slug', 'agent_advances')->first();

        if (! $account) {
            return;
        }

        $parent = Account::query()
            ->where('code', '2120')
            ->where('is_group', true)
            ->first()
            ?? Account::query()
                ->where('name', 'Accrued Expenses')
                ->where('is_group', true)
                ->first();

        if (! $parent) {
            $account->forceFill([
                'type' => 'liability',
                'report_root' => 'liabilities',
            ])->save();

            return;
        }

        DB::transaction(function () use ($account, $parent) {
            $account->forceFill([
                'parent_id' => $parent->id,
                'code' => '21207',
                'type' => 'liability',
                'report_root' => 'liabilities',
                'level' => $parent->level + 1,
            ])->save();

            app(AccountPathService::class)->refresh($account->fresh());
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('accounts')) {
            return;
        }

        $account = Account::query()->where('slug', 'agent_advances')->first();

        if (! $account) {
            return;
        }

        $parent = Account::query()
            ->where('code', '1120')
            ->where('is_group', true)
            ->first()
            ?? Account::query()
                ->where('name', 'Accounts Receivable')
                ->where('is_group', true)
                ->first();

        if (! $parent) {
            $account->forceFill([
                'type' => 'asset',
                'report_root' => 'assets',
            ])->save();

            return;
        }

        DB::transaction(function () use ($account, $parent) {
            $account->forceFill([
                'parent_id' => $parent->id,
                'code' => '11204',
                'type' => 'asset',
                'report_root' => 'assets',
                'level' => $parent->level + 1,
            ])->save();

            app(AccountPathService::class)->refresh($account->fresh());
        });
    }
};
