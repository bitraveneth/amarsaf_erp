<?php

use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            if (! Schema::hasColumn('employees', 'employee_code')) {
                $table->string('employee_code')->nullable()->unique()->after('id');
            }
            if (! Schema::hasColumn('employees', 'blood_group')) {
                $table->string('blood_group', 8)->nullable()->after('work_mobile');
            }
        });

        $departmentOrders = Schema::hasTable('hr_org_options')
            ? DB::table('hr_org_options')->where('kind', 'department')->pluck('sort_order', 'name')
            : collect();

        $counters = [];
        $people = DB::table('employees')->whereNull('employee_code')->orderBy('id')->get(['id', 'department', 'created_at']);
        foreach ($people as $person) {
            $when = $person->created_at ? Carbon::parse($person->created_at) : now();
            $order = 0;
            if ($person->department && isset($departmentOrders[$person->department])) {
                $sort = (int) $departmentOrders[$person->department];
                $order = $sort >= 10 ? (int) floor($sort / 10) : 0;
            }
            $key = $when->format('Y').'-'.$when->format('m').'-'.$order;
            $counters[$key] = ($counters[$key] ?? 0) + 1;
            DB::table('employees')->where('id', $person->id)->update([
                'employee_code' => Employee::formatCode($when->format('Y'), $when->format('m'), $order, $counters[$key]),
            ]);
        }

        if (Schema::hasTable('hr_org_options') && ! DB::table('hr_org_options')->where('kind', 'working_schedule')->exists()) {
            $now = now();
            $schedules = [
                'Sunday–Thursday, 09:00–17:00',
                'Sunday–Thursday, 09:00–18:00',
                'Monday–Friday, 09:00–17:00',
                'Monday–Saturday, 09:00–17:00',
                'Shift A, 06:00–14:00',
                'Shift B, 14:00–22:00',
                'Shift C, 22:00–06:00',
            ];
            if (Schema::hasTable('employee_contracts')) {
                $used = DB::table('employee_contracts')
                    ->whereNotNull('working_schedule')
                    ->distinct()
                    ->pluck('working_schedule');
                foreach ($used as $name) {
                    $name = trim((string) $name);
                    if ($name !== '' && ! in_array($name, $schedules, true)) {
                        $schedules[] = $name;
                    }
                }
            }
            $rows = [];
            foreach (array_values($schedules) as $index => $name) {
                $rows[] = [
                    'kind' => 'working_schedule',
                    'name' => $name,
                    'sort_order' => ($index + 1) * 10,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            DB::table('hr_org_options')->insert($rows);
        }
    }

    public function down(): void
    {
        DB::table('hr_org_options')->where('kind', 'working_schedule')->delete();

        Schema::table('employees', function (Blueprint $table) {
            if (Schema::hasColumn('employees', 'employee_code')) {
                $table->dropUnique(['employee_code']);
                $table->dropColumn('employee_code');
            }
            if (Schema::hasColumn('employees', 'blood_group')) {
                $table->dropColumn('blood_group');
            }
        });
    }
};
