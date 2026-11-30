<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('agent_advances')) {
            return;
        }

        Schema::table('agent_advances', function (Blueprint $table) {
            if (! Schema::hasColumn('agent_advances', 'payment_account_key')) {
                $table->string('payment_account_key', 100)->nullable()->after('payment_method');
            }
            if (! Schema::hasColumn('agent_advances', 'payment_instrument_id')) {
                $table->foreignId('payment_instrument_id')
                    ->nullable()
                    ->after('payment_account_key')
                    ->constrained('payment_instruments')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('agent_advances')) {
            return;
        }

        Schema::table('agent_advances', function (Blueprint $table) {
            if (Schema::hasColumn('agent_advances', 'payment_instrument_id')) {
                $table->dropConstrainedForeignId('payment_instrument_id');
            }
            if (Schema::hasColumn('agent_advances', 'payment_account_key')) {
                $table->dropColumn('payment_account_key');
            }
        });
    }
};
