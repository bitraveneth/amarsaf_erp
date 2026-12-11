<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('employee_contracts', 'extra_splits')) {
            Schema::table('employee_contracts', function (Blueprint $table) {
                $table->json('extra_splits')->nullable()->after('extra_bonuses');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('employee_contracts', 'extra_splits')) {
            Schema::table('employee_contracts', function (Blueprint $table) {
                $table->dropColumn('extra_splits');
            });
        }
    }
};
