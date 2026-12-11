<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'agent_id',
        'client_id',
        'order_type',
        'agent_reference',
        'delivery_date',
        'delivery_contact_name',
        'delivery_contact_phone',
        'delivery_address',
        'status',
        'total',
        'discount_amount',
        'shipping_amount',
        'vat_amount',
        'commission_total',
        'notes',
        'is_credit_used',
        'payment_mode',
    ];

    protected $casts = [
        'delivery_date' => 'date',
        'total' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'shipping_amount' => 'decimal:2',
        'vat_amount' => 'decimal:2',
        'commission_total' => 'decimal:2',
        'is_credit_used' => 'boolean',
    ];

    public function agent()
    {
        return $this->belongsTo(Agent::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function isReturnOrder(): bool
    {
        return in_array($this->order_type, SalesMasterOption::returnCodes(), true);
    }

    public function buyerName(): string
    {
        return $this->client?->name ?? $this->agent?->name ?? '—';
    }

    public function buyerPlace(): ?string
    {
        $place = $this->client?->district ?? $this->agent?->zone;

        return filled($place) ? $place : null;
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistory()
    {
        return $this->hasMany(OrderStatusHistory::class);
    }

    public function deliveries()
    {
        return $this->hasMany(Delivery::class);
    }

    public function delivery()
    {
        return $this->hasOne(Delivery::class)->latestOfMany();
    }

    public function invoice()
    {
        return $this->hasOne(Invoice::class);
    }
}
