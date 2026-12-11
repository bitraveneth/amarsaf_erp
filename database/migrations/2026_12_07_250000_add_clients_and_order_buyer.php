<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('clients')) {
            Schema::create('clients', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('phone')->nullable();
                $table->string('district')->nullable();
                $table->text('address')->nullable();
                $table->text('notes')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('orders', 'client_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->foreignId('client_id')->nullable()->after('agent_id')->constrained('clients')->nullOnDelete();
            });
        }

        DB::statement('ALTER TABLE orders MODIFY agent_id BIGINT UNSIGNED NULL');
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'client_id')) {
                $table->dropConstrainedForeignId('client_id');
            }
        });

        DB::statement('UPDATE orders SET agent_id = (SELECT id FROM agents ORDER BY id LIMIT 1) WHERE agent_id IS NULL');
        DB::statement('ALTER TABLE orders MODIFY agent_id BIGINT UNSIGNED NOT NULL');
    }
};
