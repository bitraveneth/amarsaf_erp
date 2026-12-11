<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SalesMasterOption extends Model
{
    public const DISTRICT = 'district';

    public const COMPLAINT_CATEGORY = 'complaint_category';

    public const PAYMENT_METHOD = 'payment_method';

    public const ORDER_TYPE = 'order_type';

    protected $fillable = [
        'kind',
        'code',
        'name',
        'is_credit',
        'reserves_stock',
        'billable',
        'earns_commission',
        'counts_as_return',
        'is_locked',
        'sort_order',
    ];

    protected $casts = [
        'is_credit' => 'boolean',
        'reserves_stock' => 'boolean',
        'billable' => 'boolean',
        'earns_commission' => 'boolean',
        'counts_as_return' => 'boolean',
        'is_locked' => 'boolean',
    ];

    public function scopeKind($query, string $kind)
    {
        return $query->where('kind', $kind)->orderBy('sort_order')->orderBy('name');
    }

    public static function names(string $kind): array
    {
        return static::query()->kind($kind)->pluck('name')->all();
    }

    public static function returnCodes(): array
    {
        $codes = static::query()
            ->where('kind', self::ORDER_TYPE)
            ->where('counts_as_return', true)
            ->pluck('code')
            ->filter()
            ->values()
            ->all();

        return $codes === [] ? ['return'] : $codes;
    }

    public static function findCode(string $kind, ?string $code): ?self
    {
        if ($code === null || $code === '') {
            return null;
        }

        return static::query()->where('kind', $kind)->where('code', $code)->first();
    }

    public static function label(string $kind, ?string $code, ?string $fallback = null): string
    {
        $option = static::findCode($kind, $code);

        if ($option) {
            return $option->name;
        }

        $text = $fallback ?? $code ?? '';

        return $text === '' ? '—' : Str::of($text)->replace('_', ' ')->title()->toString();
    }

    public function usageCount(): int
    {
        return match ($this->kind) {
            self::DISTRICT => Agent::query()->where('district', $this->name)->count()
                + Client::query()->where('district', $this->name)->count(),
            self::COMPLAINT_CATEGORY => CustomerComplaint::query()->where('category', $this->name)->count(),
            self::PAYMENT_METHOD => Order::query()->where('payment_mode', $this->code)->count(),
            self::ORDER_TYPE => Order::query()->where('order_type', $this->code)->count(),
            default => 0,
        };
    }
};
