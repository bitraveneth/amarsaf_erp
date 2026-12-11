<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KycDocumentType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'sort_order',
    ];

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public function usageCount(): int
    {
        $name = str_replace(['%', '_'], ['\\%', '\\_'], $this->name);

        return Agent::query()
            ->where(function ($query) use ($name) {
                $query->where('kyc_documents', 'like', '%"type_id":'.$this->id.',%')
                    ->orWhere('kyc_documents', 'like', '%"type_id":'.$this->id.'}%')
                    ->orWhere('kyc_documents', 'like', '%"type_name":"'.$name.'"%');
            })
            ->count();
    }
}
