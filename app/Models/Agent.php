<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Agent extends Model
{
    use HasFactory;

    public const CHANNEL_DISTRIBUTOR = 'distributor';

    public const CHANNEL_DEALER = 'dealer';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'area',
        'zone',
        'channel',
        'district',
        'location_code',
        'special_code',
        'latitude',
        'longitude',
        'credit_limit',
        'withholding_rate',
        'kyc_documents',
        'is_active',
        'parent_id',
        'bank_details',
    ];

    protected $casts = [
        'credit_limit' => 'decimal:2',
        'is_active' => 'boolean',
        'kyc_documents' => 'array',
        'latitude' => 'float',
        'longitude' => 'float',
        'withholding_rate' => 'decimal:2',
    ];

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function priceLists()
    {
        return $this->hasMany(AgentPriceList::class);
    }

    public function commissions()
    {
        return $this->hasMany(AgentCommissionRule::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function advances()
    {
        return $this->hasMany(AgentAdvance::class);
    }

    public function openAdvanceBalance(): float
    {
        return (float) $this->advances()
            ->whereIn('status', ['open', 'partial'])
            ->get()
            ->sum(fn (AgentAdvance $advance) => $advance->available_amount);
    }

    public function categoryLabel(): string
    {
        return AgentMasterOption::label(AgentMasterOption::CATEGORY, $this->channel);
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    public static function composeBank(array $fields): ?string
    {
        $lines = [];
        foreach ([
            'account_name' => 'Account name',
            'account_number' => 'Account id',
            'bank_name' => 'Bank',
            'branch' => 'Branch',
            'routing' => 'Routing',
        ] as $key => $label) {
            $value = trim((string) ($fields[$key] ?? ''));
            if ($value !== '') {
                $lines[] = $label.': '.$value;
            }
        }

        $notes = trim((string) ($fields['notes'] ?? ''));
        if ($notes !== '') {
            $lines[] = $notes;
        }

        return $lines === [] ? null : implode("\n", $lines);
    }

    /**
     * @return array{account_name: string, account_number: string, bank_name: string, branch: string, routing: string, notes: string}
     */
    public function bankForm(): array
    {
        $form = [
            'account_name' => '',
            'account_number' => '',
            'bank_name' => '',
            'branch' => '',
            'routing' => '',
            'notes' => '',
        ];
        $notes = [];

        foreach (preg_split('/\r\n|\r|\n/', (string) $this->bank_details) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            if (! preg_match('/^\s*(account\s*name|account\s*id|bank|branch|routing)\s*[:\-]\s*(.+)$/i', $line, $matches)) {
                $notes[] = $line;
                continue;
            }

            $key = strtolower((string) preg_replace('/\s+/', '_', $matches[1]));
            $key = $key === 'account_id' ? 'account_number' : $key;
            if ($key === 'bank') {
                $key = 'bank_name';
            }
            if (array_key_exists($key, $form) && $form[$key] === '') {
                $form[$key] = trim($matches[2]);
            } else {
                $notes[] = $line;
            }
        }

        $form['notes'] = implode("\n", $notes);

        return $form;
    }
}
