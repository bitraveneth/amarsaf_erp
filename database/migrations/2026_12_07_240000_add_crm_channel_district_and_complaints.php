<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agents', function (Blueprint $table) {
            if (! Schema::hasColumn('agents', 'channel')) {
                $table->string('channel', 20)->default('distributor')->after('zone');
            }
            if (! Schema::hasColumn('agents', 'district')) {
                $table->string('district')->nullable()->after('channel');
            }
        });

        DB::table('agents')->whereNotNull('parent_id')->update(['channel' => 'dealer']);
        DB::table('agents')->where('name', 'like', '%dealer%')->update(['channel' => 'dealer']);
        DB::table('agents')->whereNull('parent_id')->where(function ($query) {
            $query->whereNull('channel')->orWhere('channel', '');
        })->update(['channel' => 'distributor']);
        DB::table('agents')
            ->where(function ($query) {
                $query->whereNull('district')->orWhere('district', '');
            })
            ->whereNotNull('zone')
            ->where('zone', '!=', '')
            ->update(['district' => DB::raw('zone')]);

        if (! Schema::hasTable('customer_complaints')) {
            Schema::create('customer_complaints', function (Blueprint $table) {
                $table->id();
                $table->foreignId('agent_id')->nullable()->constrained('agents')->nullOnDelete();
                $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
                $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
                $table->string('subject');
                $table->text('details')->nullable();
                $table->string('status', 20)->default('open');
                $table->date('opened_at');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_complaints');

        Schema::table('agents', function (Blueprint $table) {
            if (Schema::hasColumn('agents', 'district')) {
                $table->dropColumn('district');
            }
            if (Schema::hasColumn('agents', 'channel')) {
                $table->dropColumn('channel');
            }
        });
    }
};
