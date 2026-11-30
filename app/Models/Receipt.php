<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Receipt extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_id',
        'amount',
        'payment_method',
        'payment_account_key',
        'payment_instrument_id',
        'received_at',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'received_at' => 'date',
        'reconciled' => 'boolean',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function paymentInstrument(): BelongsTo
    {
        return $this->belongsTo(PaymentInstrument::class);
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
