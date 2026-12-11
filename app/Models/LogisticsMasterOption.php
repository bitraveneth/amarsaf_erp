<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class LogisticsMasterOption extends Model
{
    public const DISTRICT = 'district';

    public const AREA = 'area';

    public const STATUS = 'status';

    public const WAITING = 'waiting';

    public const ON_ROAD = 'on_road';

    public const DELIVERED = 'delivered';

    public const PROBLEM = 'problem';

    protected $fillable = [
        'kind',
        'code',
        'name',
        'parent_id',
        'behavior',
        'is_locked',
        'sort_order',
    ];

    protected $casts = [
        'is_locked' => 'boolean',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function scopeKind($query, string $kind)
    {
        return $query->where('kind', $kind)->orderBy('sort_order')->orderBy('name');
    }

    public static function behaviors(): array
    {
        return [
            self::WAITING => 'Waiting to leave',
            self::ON_ROAD => 'On the road',
            self::DELIVERED => 'Delivered',
            self::PROBLEM => 'Problem',
        ];
    }

    public static function builtinBehaviors(): array
    {
        return [
            'scheduled' => self::WAITING,
            'in_transit' => self::ON_ROAD,
            'delivered' => self::DELIVERED,
            'exception' => self::PROBLEM,
        ];
    }

    public static function names(string $kind): array
    {
        if (! self::tableReady()) {
            return [];
        }

        return static::query()->kind($kind)->pluck('name')->all();
    }

    public static function behaviorOf(?string $code): ?string
    {
        $code = trim((string) $code);
        if ($code === '') {
            return null;
        }

        if (self::tableReady()) {
            $behavior = static::query()
                ->where('kind', self::STATUS)
                ->where('code', $code)
                ->value('behavior');

            if (is_string($behavior) && $behavior !== '') {
                return $behavior;
            }
        }

        return self::builtinBehaviors()[$code] ?? null;
    }

    public static function matches(?string $code, array $behaviors): bool
    {
        return in_array(self::behaviorOf($code), $behaviors, true);
    }

    public static function codesFor(array $behaviors): array
    {
        $codes = [];

        foreach (self::builtinBehaviors() as $code => $behavior) {
            if (in_array($behavior, $behaviors, true)) {
                $codes[] = $code;
            }
        }

        if (self::tableReady()) {
            $extra = static::query()
                ->where('kind', self::STATUS)
                ->whereIn('behavior', $behaviors)
                ->pluck('code')
                ->filter()
                ->all();
            $codes = array_values(array_unique(array_merge($codes, $extra)));
        }

        return $codes;
    }

    /**
     * @return array<int, array{code: string, name: string}>
     */
    public static function statusChoices(bool $includeDelivered = true): array
    {
        if (self::tableReady()) {
            $rows = static::query()
                ->where('kind', self::STATUS)
                ->when(! $includeDelivered, fn ($query) => $query->where('behavior', '!=', self::DELIVERED))
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->map(fn (self $row) => ['code' => (string) $row->code, 'name' => $row->name])
                ->all();

            if ($rows !== []) {
                return $rows;
            }
        }

        $fallback = [
            ['code' => 'scheduled', 'name' => 'Scheduled', 'behavior' => self::WAITING],
            ['code' => 'in_transit', 'name' => 'In transit', 'behavior' => self::ON_ROAD],
            ['code' => 'delivered', 'name' => 'Delivered', 'behavior' => self::DELIVERED],
            ['code' => 'exception', 'name' => 'Exception', 'behavior' => self::PROBLEM],
        ];

        return array_values(array_map(
            fn (array $row) => ['code' => $row['code'], 'name' => $row['name']],
            array_filter($fallback, fn (array $row) => $includeDelivered || $row['behavior'] !== self::DELIVERED)
        ));
    }

    public static function label(?string $code): string
    {
        $code = trim((string) $code);
        if ($code === '') {
            return '—';
        }

        if (self::tableReady()) {
            $name = static::query()
                ->where('kind', self::STATUS)
                ->where('code', $code)
                ->value('name');

            if (is_string($name) && $name !== '') {
                return $name;
            }
        }

        return Str::of($code)->replace('_', ' ')->title()->toString();
    }

    public function behaviorLabel(): string
    {
        return self::behaviors()[$this->behavior] ?? '—';
    }

    public function usageCount(): int
    {
        return match ($this->kind) {
            self::DISTRICT => DeliveryRoute::query()->where('zone', $this->name)->count()
                + static::query()->where('parent_id', $this->id)->count(),
            self::AREA => DeliveryRoute::query()
                ->where('area', $this->name)
                ->when($this->parent, fn ($query) => $query->where('zone', $this->parent->name))
                ->count(),
            self::STATUS => Delivery::query()->where('status', $this->code)->count(),
            default => 0,
        };
    }

    protected static function tableReady(): bool
    {
        static $ready = null;

        if ($ready === null) {
            $ready = Schema::hasTable('logistics_master_options');
        }

        return $ready;
    }
}
