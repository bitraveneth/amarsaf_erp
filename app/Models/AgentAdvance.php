<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AgentAdvance extends Model
{
    use HasFactory;

    protected $fillable = [
        'agent_id',
        'amount',
        'applied_amount',
        'advanced_at',
        'payment_method',
        'payment_account_key',
        'payment_instrument_id',
        'reference',
        'notes',
        'status',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'applied_amount' => 'decimal:2',
        'advanced_at' => 'date',
    ];

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    public function paymentInstrument(): BelongsTo
    {
        return $this->belongsTo(PaymentInstrument::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(AgentAdvanceApplication::class);
    }

    public function getAvailableAmountAttribute(): float
    {
        return max(0.0, (float) $this->amount - (float) $this->applied_amount);
    }

    public function depositLabel(): string
    {
        $instrument = $this->paymentInstrument;
        if ($instrument) {
            return $instrument->label();
        }

        $key = $this->payment_account_key;
        if ($key && $key !== 'bank_default') {
            return str_replace('_', ' ', $key);
        }

        return 'Default bank';
    }
}
