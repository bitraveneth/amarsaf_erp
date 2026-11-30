<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BillPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_bill_id',
        'amount',
        'paid_at',
        'method',
        'payment_account_key',
        'payment_instrument_id',
        'batch_reference',
        'reconciled',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'date',
        'reconciled' => 'boolean',
    ];

    public function bill()
    {
        return $this->belongsTo(PurchaseBill::class, 'purchase_bill_id');
    }

    public function paymentInstrument()
    {
        return $this->belongsTo(PaymentInstrument::class);
    }
}

