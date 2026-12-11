<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AgentMasterOption extends Model
{
    public const CATEGORY = 'category';

    public const ZONE = 'zone';

    public const AREA = 'area';

    protected $fillable = [
        'kind',
        'code',
        'name',
        'can_have_children',
        'earns_commission',
        'allows_credit',
        'sort_order',
    ];

    protected $casts = [
        'can_have_children' => 'boolean',
        'earns_commission' => 'boolean',
        'allows_credit' => 'boolean',
    ];

    public function scopeKind($query, string $kind)
    {
        return $query->where('kind', $kind)->orderBy('sort_order')->orderBy('name');
    }

    public static function names(string $kind): array
    {
        return static::query()->kind($kind)->pluck('name')->all();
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

        $text = trim((string) ($fallback ?? $code ?? ''));

        return $text === '' ? '—' : str($text)->replace('_', ' ')->title()->toString();
    }

    public static function shortCode(string $name): string
    {
        $words = preg_split('/\s+/', trim($name)) ?: [];
        $letters = '';

        if (count($words) > 1) {
            foreach ($words as $word) {
                $clean = preg_replace('/[^A-Za-z0-9]/', '', $word) ?? '';
                if ($clean !== '') {
                    $letters .= strtoupper($clean[0]);
                }
            }
            $letters = substr($letters, 0, 4);
        } else {
            $clean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $name) ?? '');
            $letters = substr($clean, 0, 3);
        }

        return $letters !== '' ? $letters : 'X';
    }

    public static function uniqueCode(string $kind, string $name, ?string $preferred = null): string
    {
        $base = $preferred ?: static::shortCode($name);
        $base = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $base) ?? '');
        if ($base === '') {
            $base = 'X';
        }

        $code = $base;
        $suffix = 2;
        while (static::query()->where('kind', $kind)->where('code', $code)->exists()) {
            $code = $base.$suffix;
            $suffix++;
        }

        return $code;
    }

    public function usageCount(): int
    {
        return match ($this->kind) {
            self::CATEGORY => Agent::query()->where('channel', $this->code)->count(),
            self::ZONE => Agent::query()->where('zone', $this->name)->count(),
            self::AREA => Agent::query()->where('area', $this->name)->count(),
            default => 0,
        };
    }
}
