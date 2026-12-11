<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HrOrgOption extends Model
{
    public const DEPARTMENT = 'department';

    public const POSITION = 'position';

    public const WORK_ZONE = 'work_zone';

    public const WORKING_SCHEDULE = 'working_schedule';

    public const LEAVE_TYPE = 'leave_type';

    protected $fillable = [
        'kind',
        'name',
        'sort_order',
    ];

    public function scopeKind($query, string $kind)
    {
        return $query->where('kind', $kind)->orderBy('sort_order')->orderBy('name');
    }

    public static function names(string $kind): array
    {
        return static::query()->kind($kind)->pluck('name')->all();
    }

    public static function departmentOrder(?string $name): int
    {
        if ($name === null || trim($name) === '') {
            return 0;
        }

        $sort = (int) static::query()
            ->where('kind', self::DEPARTMENT)
            ->where('name', $name)
            ->value('sort_order');

        if ($sort < 10) {
            return 0;
        }

        return (int) floor($sort / 10);
    }
}
