<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $map = [
            'annual' => 'Annual',
            'sick' => 'Sick',
            'casual' => 'Casual',
            'unpaid' => 'Unpaid',
            'maternity' => 'Maternity',
            'paternity' => 'Paternity',
            'other' => 'Other',
        ];

        foreach (['employee_leaves', 'employee_leave_balances'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach ($map as $from => $to) {
                DB::table($table)->where('type', $from)->update(['type' => $to]);
            }
        }

        if (! Schema::hasTable('hr_org_options') || DB::table('hr_org_options')->where('kind', 'leave_type')->exists()) {
            return;
        }

        $names = array_values($map);
        if (Schema::hasTable('employee_leaves')) {
            foreach (DB::table('employee_leaves')->whereNotNull('type')->distinct()->pluck('type') as $name) {
                $name = trim((string) $name);
                if ($name !== '' && ! in_array($name, $names, true)) {
                    $names[] = $name;
                }
            }
        }

        $now = now();
        $rows = [];
        foreach (array_values($names) as $index => $name) {
            $rows[] = [
                'kind' => 'leave_type',
                'name' => $name,
                'sort_order' => ($index + 1) * 10,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('hr_org_options')->insert($rows);
    }

    public function down(): void
    {
        DB::table('hr_org_options')->where('kind', 'leave_type')->delete();
    }
};
