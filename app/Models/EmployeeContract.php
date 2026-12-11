<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeeContract extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_ON_HOLD = 'on_hold';
    public const STATUS_ENDED = 'ended';

    protected $fillable = [
        'employee_id',
        'contract_template_id',
        'reference',
        'start_date',
        'end_date',
        'working_schedule',
        'salary_amount',
        'gross_salary',
        'house_allowance',
        'medical_allowance',
        'travel_allowance',
        'dearness_allowance',
        'bonus',
        'festival_bonus',
        'extra_bonuses',
        'extra_splits',
        'status',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'salary_amount' => 'decimal:2',
        'gross_salary' => 'decimal:2',
        'house_allowance' => 'decimal:2',
        'medical_allowance' => 'decimal:2',
        'travel_allowance' => 'decimal:2',
        'dearness_allowance' => 'decimal:2',
        'bonus' => 'decimal:2',
        'festival_bonus' => 'decimal:2',
        'extra_bonuses' => 'array',
        'extra_splits' => 'array',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function template()
    {
        return $this->belongsTo(ContractTemplate::class, 'contract_template_id');
    }

    /** Monthly bill — salary split plus daily allowance. */
    public function monthlyBill(): float
    {
        $extra = 0.0;
        foreach ($this->extra_splits ?? [] as $line) {
            $extra += (float) ($line['amount'] ?? 0);
        }

        return (float) ($this->salary_amount ?? 0)
            + (float) ($this->house_allowance ?? 0)
            + (float) ($this->medical_allowance ?? 0)
            + (float) ($this->travel_allowance ?? 0)
            + $extra
            + (float) ($this->dearness_allowance ?? 0);
    }

    public static function nextReference(): string
    {
        $prefix = 'CT-'.now()->format('Y').'-';
        $number = (int) static::query()->where('reference', 'like', $prefix.'%')->count() + 1;

        do {
            $reference = $prefix.str_pad((string) $number, 3, '0', STR_PAD_LEFT);
            $number++;
        } while (static::query()->where('reference', $reference)->exists());

        return $reference;
    }

    public static function normalizeStatus(?string $status): string
    {
        return match (strtolower((string) $status)) {
            'expired' => self::STATUS_ENDED,
            'draft' => self::STATUS_ON_HOLD,
            self::STATUS_ACTIVE => self::STATUS_ACTIVE,
            self::STATUS_ENDED => self::STATUS_ENDED,
            default => self::STATUS_ON_HOLD,
        };
    }

    public function getStatusAttribute($value): string
    {
        return self::normalizeStatus($value);
    }

    public function setStatusAttribute($value): void
    {
        $this->attributes['status'] = self::normalizeStatus($value);
    }
}
