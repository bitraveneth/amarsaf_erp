<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hr_org_options')) {
            Schema::dropIfExists('payroll_components');
            Schema::dropIfExists('hr_org_options');
        }

        if (Schema::hasColumn('employee_contracts', 'gross_salary')) {
            Schema::table('employee_contracts', function (Blueprint $table) {
                $table->dropColumn(['gross_salary', 'house_allowance', 'medical_allowance', 'festival_bonus', 'extra_bonuses']);
            });
        }

        Schema::create('hr_org_options', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 32);
            $table->string('name');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['kind', 'name']);
        });

        Schema::create('payroll_components', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('name');
            $table->string('group', 32);
            $table->string('basis', 16)->default('gross');
            $table->decimal('percent', 8, 2)->default(0);
            $table->unsignedSmallInteger('times_per_year')->nullable();
            $table->boolean('is_locked')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('employee_contracts', function (Blueprint $table) {
            $table->decimal('gross_salary', 12, 2)->nullable()->after('working_schedule');
            $table->decimal('house_allowance', 12, 2)->nullable()->after('salary_amount');
            $table->decimal('medical_allowance', 12, 2)->nullable()->after('house_allowance');
            $table->decimal('festival_bonus', 12, 2)->nullable()->after('bonus');
            $table->json('extra_bonuses')->nullable()->after('festival_bonus');
        });

        $now = now();
        $org = [
            'department' => ['Sales & Marketing', 'Inventory & Logistics', 'Production', 'HR & People', 'Finance'],
            'position' => ['Marketing Manager', 'Sales Representative', 'Sales Manager', 'Production Supervisor', 'QC Officer', 'HR Officer', 'Accountant'],
            'work_zone' => ['Dhaka North', 'Dhaka South', 'Chattogram', 'Rajshahi', 'Khulna', 'Sylhet', 'Factory'],
        ];

        if (Schema::hasTable('employees')) {
            foreach (['department' => 'department', 'position' => 'job_position', 'work_zone' => 'work_zone'] as $kind => $column) {
                $existing = DB::table('employees')->whereNotNull($column)->distinct()->pluck($column);
                foreach ($existing as $name) {
                    $name = trim((string) $name);
                    if ($name !== '' && ! in_array($name, $org[$kind], true)) {
                        $org[$kind][] = $name;
                    }
                }
            }
        }

        $rows = [];
        foreach ($org as $kind => $names) {
            $seen = [];
            $index = 0;
            foreach ($names as $name) {
                $key = mb_strtolower(trim($name));
                if ($key === '' || isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $index++;
                $rows[] = [
                    'kind' => $kind,
                    'name' => trim($name),
                    'sort_order' => $index * 10,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        DB::table('hr_org_options')->insert($rows);

        DB::table('payroll_components')->insert([
            ['code' => 'basic', 'name' => 'Basic salary', 'group' => 'salary_split', 'basis' => 'gross', 'percent' => 50, 'times_per_year' => null, 'is_locked' => true, 'is_active' => true, 'sort_order' => 10, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'house', 'name' => 'House allowance', 'group' => 'salary_split', 'basis' => 'gross', 'percent' => 25, 'times_per_year' => null, 'is_locked' => true, 'is_active' => true, 'sort_order' => 20, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'medical', 'name' => 'Medical allowance', 'group' => 'salary_split', 'basis' => 'gross', 'percent' => 15, 'times_per_year' => null, 'is_locked' => true, 'is_active' => true, 'sort_order' => 30, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'conveyance', 'name' => 'Conveyance', 'group' => 'salary_split', 'basis' => 'gross', 'percent' => 10, 'times_per_year' => null, 'is_locked' => true, 'is_active' => true, 'sort_order' => 40, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'festival', 'name' => 'Festival bonus', 'group' => 'bonus', 'basis' => 'basic', 'percent' => 100, 'times_per_year' => 2, 'is_locked' => true, 'is_active' => true, 'sort_order' => 50, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::table('employee_contracts', function (Blueprint $table) {
            $table->dropColumn(['gross_salary', 'house_allowance', 'medical_allowance', 'festival_bonus', 'extra_bonuses']);
        });

        Schema::dropIfExists('payroll_components');
        Schema::dropIfExists('hr_org_options');
    }
};
