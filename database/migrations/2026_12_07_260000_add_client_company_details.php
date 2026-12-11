<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            if (! Schema::hasColumn('clients', 'client_type')) {
                $table->string('client_type', 20)->default('person')->after('name');
            }
            if (! Schema::hasColumn('clients', 'contact_name')) {
                $table->string('contact_name')->nullable()->after('client_type');
            }
            if (! Schema::hasColumn('clients', 'email')) {
                $table->string('email')->nullable()->after('phone');
            }
            if (! Schema::hasColumn('clients', 'division')) {
                $table->string('division')->nullable()->after('district');
            }
            if (! Schema::hasColumn('clients', 'postal_code')) {
                $table->string('postal_code', 20)->nullable()->after('division');
            }
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            foreach (['postal_code', 'division', 'email', 'contact_name', 'client_type'] as $column) {
                if (Schema::hasColumn('clients', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
