<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollComponent extends Model
{
    public const GROUP_SPLIT = 'salary_split';

    public const GROUP_BONUS = 'bonus';

    protected $fillable = [
        'code',
        'name',
        'group',
        'basis',
        'percent',
        'times_per_year',
        'is_locked',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'percent' => 'decimal:2',
        'times_per_year' => 'integer',
        'is_locked' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }

    /**
     * @return array{basic: float, house: float, medical: float, conveyance: float, festival: float, festival_times: int, extras: array<int, array<string, mixed>>, bonus_total: float, monthly: float}
     */
    public static function breakdown(float $gross): array
    {
        $components = static::query()->active()->get();
        $splits = $components->where('group', self::GROUP_SPLIT)->values();
        $amountFor = function (string $code) use ($splits, $gross): float {
            $row = $splits->firstWhere('code', $code);

            return $row ? round($gross * (float) $row->percent / 100, 2) : 0.0;
        };

        $basic = $amountFor('basic');
        $house = $amountFor('house');
        $medical = $amountFor('medical');
        $conveyance = $amountFor('conveyance');

        $splitExtras = [];
        $splitExtraTotal = 0.0;
        foreach ($splits as $line) {
            if (in_array($line->code, ['basic', 'house', 'medical', 'conveyance'], true)) {
                continue;
            }
            $amount = round($gross * (float) $line->percent / 100, 2);
            $splitExtras[] = [
                'code' => $line->code,
                'name' => $line->name,
                'percent' => (float) $line->percent,
                'amount' => $amount,
            ];
            $splitExtraTotal += $amount;
        }

        $festival = $components->firstWhere('code', 'festival');
        $festivalTimes = (int) ($festival->times_per_year ?? 2);
        $festivalAmount = round($basic * (float) ($festival->percent ?? 100) / 100 * max(1, $festivalTimes), 2);

        $extras = [];
        $extraTotal = 0.0;
        foreach ($components->where('group', self::GROUP_BONUS)->where('code', '!=', 'festival') as $bonus) {
            $times = max(1, (int) ($bonus->times_per_year ?? 1));
            $amount = round($basic * (float) $bonus->percent / 100 * $times, 2);
            $extras[] = [
                'code' => $bonus->code,
                'name' => $bonus->name,
                'percent' => (float) $bonus->percent,
                'times_per_year' => $times,
                'amount' => $amount,
            ];
            $extraTotal += $amount;
        }

        return [
            'basic' => $basic,
            'house' => $house,
            'medical' => $medical,
            'conveyance' => $conveyance,
            'festival' => $festivalAmount,
            'festival_times' => $festivalTimes,
            'festival_percent' => (float) ($festival->percent ?? 100),
            'extras' => $extras,
            'bonus_total' => round($festivalAmount + $extraTotal, 2),
            'split_extras' => $splitExtras,
            'monthly' => round($basic + $house + $medical + $conveyance + $splitExtraTotal, 2),
            'splits' => $splits,
        ];
    }
}
