<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('manufacturing_master_options')) {
            return;
        }

        if (! Schema::hasColumn('manufacturing_master_options', 'code')) {
            Schema::table('manufacturing_master_options', function (Blueprint $table) {
                $table->string('code', 40)->nullable()->after('name');
            });
        }

        $decisions = [
            ['name' => 'Approve all — fit for sale', 'code' => 'approve_all', 'sort_order' => 10],
            ['name' => 'Partial approval — some units rejected', 'code' => 'partial', 'sort_order' => 20],
            ['name' => 'Reject all — not fit for sale', 'code' => 'reject_all', 'sort_order' => 30],
        ];

        foreach ($decisions as $decision) {
            $exists = DB::table('manufacturing_master_options')
                ->where('kind', 'qc_decision')
                ->where('code', $decision['code'])
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('manufacturing_master_options')->insert([
                'kind' => 'qc_decision',
                'name' => $decision['name'],
                'code' => $decision['code'],
                'capacity' => null,
                'sort_order' => $decision['sort_order'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('manufacturing_master_options')) {
            return;
        }

        DB::table('manufacturing_master_options')->where('kind', 'qc_decision')->delete();

        if (Schema::hasColumn('manufacturing_master_options', 'code')) {
            Schema::table('manufacturing_master_options', function (Blueprint $table) {
                $table->dropColumn('code');
            });
        }
    }
};
