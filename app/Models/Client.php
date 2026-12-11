<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    public const TYPE_PERSON = 'person';

    public const TYPE_COMPANY = 'company';

    public const DIVISIONS = [
        'Dhaka',
        'Chattogram',
        'Rajshahi',
        'Khulna',
        'Barishal',
        'Sylhet',
        'Rangpur',
        'Mymensingh',
    ];

    protected $fillable = [
        'name',
        'client_type',
        'contact_name',
        'phone',
        'email',
        'district',
        'division',
        'postal_code',
        'address',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function typeLabel(): string
    {
        return $this->client_type === self::TYPE_COMPANY ? 'Company' : 'Person';
    }

    public function addressLine(): string
    {
        return collect([$this->address, $this->district, $this->division, $this->postal_code])
            ->filter(fn ($part) => filled($part))
            ->implode(', ');
    }
}
