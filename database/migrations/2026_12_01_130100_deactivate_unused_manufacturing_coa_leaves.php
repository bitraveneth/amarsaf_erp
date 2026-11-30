<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Classic manufacturing-account leaves are unused under WAC + BOM costing.
     * Keep raw_material_consumption (51001); deactivate the rest and rename the root.
     */
    public function up(): void
    {
        if (! Schema::hasTable('accounts')) {
            return;
        }

        $unusedCodes = [
            '51002',
            '5200', '52001', '52002',
            '5300', '53001', '53002', '53003', '53004',
            '5400', '54001', '54002',
        ];

        $unusedSlugs = [
            'packing_material_consumption',
            'factory_labor_wages',
            'production_staff_salary',
            'factory_electricity',
            'machinery_rent',
            'factory_maintenance',
            'production_consumables',
            'opening_stock',
            'closing_stock',
        ];

        DB::table('accounts')
            ->where(function ($query) use ($unusedCodes, $unusedSlugs) {
                $query->whereIn('code', $unusedCodes)
                    ->orWhereIn('slug', $unusedSlugs);
            })
            ->update([
                'is_active' => false,
                'updated_at' => now(),
            ]);

        DB::table('accounts')
            ->where(function ($query) {
                $query->where('slug', 'manufacturing_root')
                    ->orWhere(function ($inner) {
                        $inner->where('code', '5000')
                            ->where('report_root', 'manufacturing');
                    });
            })
            ->update([
                'name' => 'Cost of Goods Sold',
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('accounts')) {
            return;
        }

        $unusedCodes = [
            '51002',
            '5200', '52001', '52002',
            '5300', '53001', '53002', '53003', '53004',
            '5400', '54001', '54002',
        ];

        DB::table('accounts')
            ->whereIn('code', $unusedCodes)
            ->update([
                'is_active' => true,
                'updated_at' => now(),
            ]);

        DB::table('accounts')
            ->where('slug', 'manufacturing_root')
            ->update([
                'name' => 'Manufacturing Account',
                'updated_at' => now(),
            ]);
    }
};
