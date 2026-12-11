<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    use HasFactory;

    public const BLOOD_GROUPS = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    protected $fillable = [
        'employee_code',
        'name',
        'photo_path',
        'work_email',
        'work_phone',
        'work_mobile',
        'blood_group',
        'department',
        'job_position',
        'work_zone',
        'tags',
        'cv_path',
    ];

    protected $casts = [
        'tags' => 'array',
    ];

    public static function formatCode(string $year, string $month, int $departmentOrder, int $sequence): string
    {
        return sprintf(
            'SAF-%s-%s-%02d-%03d',
            $year,
            $month,
            max(0, min(99, $departmentOrder)),
            max(1, $sequence)
        );
    }

    public static function nextCode(?string $department = null, bool $lock = false): string
    {
        $year = now()->format('Y');
        $month = now()->format('m');
        $prefix = sprintf('SAF-%s-%s-%02d-', $year, $month, HrOrgOption::departmentOrder($department));
        $query = static::query()->where('employee_code', 'like', $prefix.'%');
        if ($lock) {
            $query->lockForUpdate();
        }
        $latest = $query->orderByDesc('employee_code')->value('employee_code');
        $sequence = 1;
        if (is_string($latest) && preg_match('/-(\d{3})$/', $latest, $match)) {
            $sequence = ((int) $match[1]) + 1;
        }

        return static::formatCode($year, $month, HrOrgOption::departmentOrder($department), $sequence);
    }

    public function user()
    {
        return $this->hasOne(User::class);
    }

    public function contracts()
    {
        return $this->hasMany(EmployeeContract::class);
    }

    public function allowances()
    {
        return $this->hasMany(EmployeeAllowance::class);
    }

    public function equipment()
    {
        return $this->hasMany(EmployeeEquipment::class);
    }

    public function badges()
    {
        return $this->belongsToMany(Badge::class, 'employee_badges')
            ->withPivot(['granted_at', 'granted_by', 'note'])
            ->withTimestamps();
    }

    public function leaves()
    {
        return $this->hasMany(EmployeeLeave::class);
    }

    public function locationLogs()
    {
        return $this->hasMany(EmployeeLocationLog::class);
    }

    public function overtime()
    {
        return $this->hasMany(EmployeeOvertime::class);
    }
}
