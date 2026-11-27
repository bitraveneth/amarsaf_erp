<?php

namespace App\Services\Accounting;

use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\JournalEntry;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * LOCAL-PENDING-PUSH: COA ledger opening balance (exclude expense).
 * Keep this service when bundling the next production push — it was built locally
 * because live/desktop work never landed in git.
 */
class AccountOpeningBalanceService
{
    public const JOURNAL_TYPE = 'account_opening';

    public function __construct(
        protected AccountingService $accounting,
        protected AccountResolver $accounts,
    ) {
    }

    public function supports(Account $account): bool
    {
        return ! $account->is_group && $account->type !== 'expense';
    }

    /**
     * LOCAL-PENDING-PUSH: all COA ledgers eligible for opening balances — keep on next push.
     */
    public function eligibleLedgers(): Collection
    {
        return Account::query()
            ->ledgers()
            ->where('type', '!=', 'expense')
            ->where('is_active', true)
            ->orderBy('code')
            ->get();
    }

    /**
     * Rows for the chart-wide opening balances screen.
     *
     * @return array{rows: Collection, total_debit: float, total_credit: float, as_of: string}
     */
    public function chartRows(): array
    {
        $ledgers = $this->eligibleLedgers();
        $openings = $this->currentByAccountIds($ledgers->pluck('id')->all());
        $asOf = $this->defaultDate()->toDateString();
        $totalDebit = 0.0;
        $totalCredit = 0.0;

        $rows = $ledgers->map(function (Account $account) use ($openings, &$totalDebit, &$totalCredit, &$asOf) {
            $opening = $openings->get($account->id);
            $amount = (float) ($opening['amount'] ?? 0);
            $side = $this->defaultSide((string) $account->type);

            if ($amount >= 0.01) {
                if ($side === 'debit') {
                    $totalDebit += $amount;
                } else {
                    $totalCredit += $amount;
                }
            }

            if (! empty($opening['date'])) {
                $asOf = $opening['date'];
            }

            return [
                'account' => $account,
                'amount' => $amount,
                'side' => $side,
                'journal_number' => $opening['journal_number'] ?? null,
                'date' => $opening['date'] ?? null,
            ];
        });

        return [
            'rows' => $rows,
            'total_debit' => round($totalDebit, 2),
            'total_credit' => round($totalCredit, 2),
            'as_of' => $asOf,
        ];
    }

    /**
     * @param  array<int, float|string|null>  $amountsByAccountId
     * @return array{updated: int, cleared: int}
     */
    public function syncMany(array $amountsByAccountId, ?Carbon $date = null): array
    {
        $updated = 0;
        $cleared = 0;
        $entryDate = $date?->copy()->startOfDay() ?? $this->defaultDate();
        $accounts = Account::query()
            ->whereIn('id', array_map('intval', array_keys($amountsByAccountId)))
            ->get()
            ->keyBy('id');

        foreach ($amountsByAccountId as $accountId => $rawAmount) {
            $account = $accounts->get((int) $accountId);
            if (! $account || ! $this->supports($account)) {
                continue;
            }

            $amount = is_numeric($rawAmount) ? round(abs((float) $rawAmount), 2) : 0.0;
            $before = $this->current($account);
            $this->sync($account, $amount, $entryDate);

            if ($amount < 0.01) {
                if ($before) {
                    $cleared++;
                }
            } else {
                $updated++;
            }
        }

        return compact('updated', 'cleared');
    }

    /**
     * @param  list<int>  $accountIds
     * @return Collection<int, array{amount: float, date: string, journal_id: int, journal_number: string}>
     */
    public function currentByAccountIds(array $accountIds): Collection
    {
        if ($accountIds === []) {
            return collect();
        }

        $journals = JournalEntry::query()
            ->with('lines')
            ->where('journal_type', self::JOURNAL_TYPE)
            ->where('source_type', Account::class)
            ->whereIn('source_id', $accountIds)
            ->where('status', 'posted')
            ->orderByDesc('id')
            ->get()
            ->unique('source_id')
            ->keyBy('source_id');

        $mapped = collect();

        foreach ($accountIds as $accountId) {
            $journal = $journals->get((int) $accountId);
            if (! $journal) {
                continue;
            }

            $line = $journal->lines->firstWhere('account_id', (int) $accountId);
            if (! $line) {
                continue;
            }

            $debit = round((float) $line->debit, 2);
            $credit = round((float) $line->credit, 2);

            $mapped->put((int) $accountId, [
                'amount' => $debit >= $credit ? $debit : $credit,
                'date' => Carbon::parse($journal->entry_date)->toDateString(),
                'journal_id' => $journal->id,
                'journal_number' => $journal->number,
            ]);
        }

        return $mapped;
    }

    /**
     * @return array{amount: float, date: string, journal_id: int, journal_number: string}|null
     */
    public function current(Account $account): ?array
    {
        return $this->currentByAccountIds([$account->id])->get($account->id);
    }

    public function defaultDate(): Carbon
    {
        $open = AccountingPeriod::query()
            ->where('is_closed', false)
            ->orderBy('start_date')
            ->first();

        if ($open) {
            return Carbon::parse($open->start_date)->startOfDay();
        }

        return Carbon::today()->startOfDay();
    }

    public function defaultSide(string $type): string
    {
        return in_array($type, ['liability', 'equity', 'income'], true) ? 'credit' : 'debit';
    }

    public function clear(Account $account): void
    {
        // LOCAL-PENDING-PUSH: reverse (do not hard-delete) so opening history remains — keep on next push.
        $journal = $this->postedOpeningJournal($account);

        if ($journal) {
            $this->accounting->reverse(
                $journal,
                'Cleared opening balance — '.$account->code.' '.$account->name
            );
        }
    }

    /**
     * Opening voucher history for the account show page (current + cleared/replaced).
     *
     * @return Collection<int, array{journal_id: int, journal_number: string, status: string, amount: float, side: string, date: string, description: ?string}>
     */
    public function history(Account $account): Collection
    {
        if ($account->is_group) {
            return collect();
        }

        return JournalEntry::query()
            ->with('lines')
            ->where('journal_type', self::JOURNAL_TYPE)
            ->where('source_type', Account::class)
            ->where('source_id', $account->id)
            ->whereIn('status', ['posted', 'reversed'])
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->get()
            ->map(function (JournalEntry $journal) use ($account) {
                $line = $journal->lines->firstWhere('account_id', $account->id);
                $debit = round((float) ($line?->debit ?? 0), 2);
                $credit = round((float) ($line?->credit ?? 0), 2);
                $side = $debit >= $credit ? 'debit' : 'credit';

                return [
                    'journal_id' => $journal->id,
                    'journal_number' => $journal->number,
                    'status' => $journal->status,
                    'amount' => $side === 'debit' ? $debit : $credit,
                    'side' => $side,
                    'date' => Carbon::parse($journal->entry_date)->toDateString(),
                    'description' => $journal->description,
                ];
            })
            ->values();
    }

    /**
     * Replace or clear the opening-balance journal for a ledger.
     * Amount only — side follows the account's normal balance (asset/expense debit,
     * liability/equity/income credit). Empty / zero clears any existing opening entry.
     * Groups and expense ledgers cannot hold an opening balance (any prior entry is cleared).
     */
    public function sync(Account $account, ?float $amount, ?Carbon $date): void
    {
        $amount = round(abs((float) $amount), 2);

        if (! $this->supports($account) || $amount < 0.01) {
            $this->clear($account);

            return;
        }

        $current = $this->current($account);
        $side = $this->defaultSide((string) $account->type);
        // Date is system-managed (books/open period). Callers may pass null.
        $entryDate = $date?->copy()->startOfDay()
            ?? ($current['date'] ?? null)
            ?? $this->defaultDate();
        if (! $entryDate instanceof Carbon) {
            $entryDate = Carbon::parse($entryDate)->startOfDay();
        }

        if (
            $current
            && abs($current['amount'] - $amount) < 0.01
            && $current['date'] === $entryDate->toDateString()
        ) {
            return;
        }

        $this->clear($account);

        $offset = $this->offsetAccount($account);
        $description = 'Opening balance — '.$account->code.' '.$account->name;

        $lines = $side === 'debit'
            ? [
                ['account_id' => $account->id, 'debit' => $amount, 'credit' => 0, 'description' => $description],
                ['account_id' => $offset->id, 'debit' => 0, 'credit' => $amount, 'description' => $description],
            ]
            : [
                ['account_id' => $account->id, 'debit' => 0, 'credit' => $amount, 'description' => $description],
                ['account_id' => $offset->id, 'debit' => $amount, 'credit' => 0, 'description' => $description],
            ];

        $this->accounting->post(self::JOURNAL_TYPE, $entryDate, $lines, [
            'description' => $description,
            'source_type' => Account::class,
            'source_id' => $account->id,
            'created_at' => $entryDate->copy()->setTime(8, 0),
        ]);
    }

    protected function postedOpeningJournal(Account $account): ?JournalEntry
    {
        return JournalEntry::query()
            ->with('lines')
            ->where('journal_type', self::JOURNAL_TYPE)
            ->where('source_type', Account::class)
            ->where('source_id', $account->id)
            ->where('status', 'posted')
            ->latest('id')
            ->first();
    }

    protected function offsetAccount(Account $account): Account
    {
        $offset = $this->accounts->resolve('retained_earnings');

        if ((int) $offset->id === (int) $account->id) {
            $fallback = Account::query()
                ->ledgers()
                ->where('type', 'equity')
                ->where('id', '!=', $account->id)
                ->where('is_active', true)
                ->orderBy('code')
                ->first();

            if (! $fallback) {
                throw new InvalidArgumentException(
                    'Cannot post an opening balance to Retained Earnings without another equity ledger as the offset.'
                );
            }

            return $fallback;
        }

        return $offset;
    }
}
