<?php

namespace App\Support;

use App\Models\Agent;
use App\Models\AgentMasterOption;

class AgentNumber
{
    public static function next(?string $zone, ?string $area): string
    {
        $zoneCode = self::code(AgentMasterOption::ZONE, $zone) ?? 'AGT';
        $areaCode = self::code(AgentMasterOption::AREA, $area);
        $prefix = $areaCode ? $zoneCode.'-'.$areaCode : $zoneCode;

        for ($sequence = 1; $sequence <= 9999; $sequence++) {
            $number = $prefix.'-'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
            $taken = Agent::query()
                ->where(function ($query) use ($number) {
                    $query->where('special_code', $number)
                        ->orWhere('location_code', $number);
                })
                ->exists();

            if (! $taken) {
                return $number;
            }
        }

        return $prefix.'-'.now()->format('His');
    }

    private static function code(string $kind, ?string $name): ?string
    {
        $name = trim((string) $name);
        if ($name === '') {
            return null;
        }

        $option = AgentMasterOption::query()->where('kind', $kind)->where('name', $name)->first();

        return $option?->code ?: AgentMasterOption::shortCode($name);
    }
}
