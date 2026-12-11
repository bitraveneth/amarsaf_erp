<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class ManufacturingMasterOption extends Model
{
    public const LINE = 'line';

    public const SHIFT = 'shift';

    public const BATCH_CODE = 'batch_code';

    public const QC_DECISION = 'qc_decision';

    public const QC_RESULTS = [
        'approve_all' => 'Approve all',
        'partial' => 'Partial',
        'reject_all' => 'Reject all',
    ];

    protected $fillable = [
        'kind',
        'name',
        'code',
        'capacity',
        'sort_order',
    ];

    protected $casts = [
        'capacity' => 'integer',
    ];

    public function scopeKind($query, string $kind)
    {
        return $query->where('kind', $kind)->orderBy('sort_order')->orderBy('name');
    }

    public static function tableReady(): bool
    {
        return Schema::hasTable('manufacturing_master_options');
    }

    public static function names(string $kind): array
    {
        if (! self::tableReady()) {
            return [];
        }

        return self::query()->kind($kind)->pluck('name')->all();
    }

    /**
     * @return array<int, string>
     */
    public static function choices(string $kind, ?string $current = null): array
    {
        $names = self::names($kind);

        if ($names === []) {
            $names = $kind === self::LINE
                ? ['Line 1', 'Line 2']
                : ['Morning', 'Evening', 'Night'];
        }

        $current = trim((string) $current);
        if ($current !== '' && ! in_array($current, $names, true)) {
            $names[] = $current;
        }

        return $names;
    }

    /**
     * @return array<string, int>|null
     */
    public static function capacityMap(): ?array
    {
        if (! self::tableReady()) {
            return null;
        }

        $lines = self::query()->kind(self::LINE)->get();
        $shifts = self::query()->kind(self::SHIFT)->pluck('name');
        $map = [];

        foreach ($lines as $line) {
            if ($line->capacity === null || $shifts->isEmpty()) {
                continue;
            }

            foreach ($shifts as $shift) {
                $map[strtolower($line->name).'|'.strtolower($shift)] = (int) $line->capacity;
            }
        }

        return $map;
    }

    public static function batchPattern(): string
    {
        if (! self::tableReady()) {
            return \App\Services\Manufacturing\BatchCodeGenerator::DEFAULT_PATTERN;
        }

        $pattern = self::query()->where('kind', self::BATCH_CODE)->value('name');
        $pattern = trim((string) $pattern);

        return $pattern !== '' ? $pattern : \App\Services\Manufacturing\BatchCodeGenerator::DEFAULT_PATTERN;
    }

    /**
     * @return Collection<int, self>
     */
    public static function qcDecisions(): Collection
    {
        $defaults = collect([
            ['name' => 'Approve all — fit for sale', 'code' => 'approve_all'],
            ['name' => 'Partial approval — some units rejected', 'code' => 'partial'],
            ['name' => 'Reject all — not fit for sale', 'code' => 'reject_all'],
        ])->map(fn (array $row) => new self($row));

        if (! self::tableReady() || ! Schema::hasColumn('manufacturing_master_options', 'code')) {
            return $defaults;
        }

        $rows = self::query()->kind(self::QC_DECISION)->get();

        return $rows->isEmpty() ? $defaults : $rows;
    }

    public function isLastQcResult(): bool
    {
        if ($this->kind !== self::QC_DECISION || $this->code === null || ! self::tableReady()) {
            return false;
        }

        return ! self::query()
            ->where('kind', self::QC_DECISION)
            ->where('code', $this->code)
            ->whereKeyNot($this->id)
            ->exists();
    }

    public function usageCount(): int
    {
        if ($this->kind === self::QC_DECISION || $this->kind === self::BATCH_CODE) {
            return 0;
        }

        if (! Schema::hasTable('production_runs')) {
            return 0;
        }

        $column = $this->kind === self::SHIFT ? 'shift' : 'line';

        return ProductionRun::query()->where($column, $this->name)->count();
    }
};
