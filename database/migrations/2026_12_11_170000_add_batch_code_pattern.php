<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('manufacturing_master_options')) {
            return;
        }

        $exists = DB::table('manufacturing_master_options')
            ->where('kind', 'batch_code')
            ->exists();

        if ($exists) {
            return;
        }

        DB::table('manufacturing_master_options')->insert([
            'kind' => 'batch_code',
            'name' => '{SKU}-{YYYYMMDD}-{SEQ:3}',
            'capacity' => null,
            'sort_order' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('manufacturing_master_options')) {
            return;
        }

        DB::table('manufacturing_master_options')->where('kind', 'batch_code')->delete();
    }
};
