<?php

namespace App\Services\Accounting;

use App\Models\Account;

class AccountPathService
{
    public function refresh(Account $account): Account
    {
        $path = $account->parent_id
            ? trim((Account::find($account->parent_id))?->path, '/') . '/' . $account->id . '/'
            : '/' . $account->id . '/';

        $account->path = $path;
        $account->saveQuietly();

        foreach ($account->children as $child) {
            $this->refresh($child);
        }

        return $account->fresh();
    }

    public function assignHierarchy(Account $account, ?Account $parent): void
    {
        if ($parent) {
            $account->parent_id = $parent->id;
            $account->level = $parent->level + 1;
            $account->report_root = $account->report_root ?: $parent->report_root;
            $account->type = $account->type ?: $parent->type;
        } else {
            $account->parent_id = null;
            $account->level = 0;
        }
    }

    /**
     * LOCAL-PENDING-PUSH: auto chart-of-accounts codes for new subgroup/ledger — keep on next push.
     * Follows existing hierarchy (e.g. parent 1111 → 11111, 11112, …).
     */
    public function nextChildCode(?Account $parent): string
    {
        if (! $parent) {
            $roots = Account::query()
                ->roots()
                ->pluck('code')
                ->filter(fn ($code) => ctype_digit((string) $code))
                ->map(fn ($code) => (int) $code);

            if ($roots->isNotEmpty()) {
                $max = $roots->max();
                $next = (intdiv($max, 1000) * 1000) + 1000;

                return $this->uniqueCode((string) max($next, $max + 1));
            }

            return $this->uniqueCode('1000');
        }

        $numeric = $parent->children()
            ->pluck('code')
            ->filter(fn ($code) => ctype_digit((string) $code))
            ->map(fn ($code) => (int) $code);

        if ($numeric->isNotEmpty()) {
            return $this->uniqueCode((string) ($numeric->max() + 1));
        }

        $base = preg_replace('/\D+/', '', (string) $parent->code) ?: '1000';
        $suffix = 1;

        do {
            $candidate = $base.(string) $suffix;
            $suffix++;
        } while (Account::query()->where('code', $candidate)->exists());

        return $candidate;
    }

    protected function uniqueCode(string $code): string
    {
        $candidate = $code;
        $n = 1;

        while (Account::query()->where('code', $candidate)->exists()) {
            if (ctype_digit($code)) {
                $candidate = (string) ((int) $code + $n);
            } else {
                $candidate = $code.'_'.$n;
            }
            $n++;
        }

        return $candidate;
    }
}
