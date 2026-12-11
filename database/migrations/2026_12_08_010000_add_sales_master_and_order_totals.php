<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sales_master_options')) {
            Schema::create('sales_master_options', function (Blueprint $table) {
                $table->id();
                $table->string('kind', 40);
                $table->string('code', 40)->nullable();
                $table->string('name');
                $table->boolean('is_credit')->default(false);
                $table->boolean('reserves_stock')->default(true);
                $table->boolean('billable')->default(true);
                $table->boolean('earns_commission')->default(false);
                $table->boolean('counts_as_return')->default(false);
                $table->boolean('is_locked')->default(false);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
                $table->unique(['kind', 'name']);
                $table->unique(['kind', 'code']);
            });
        }

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE orders MODIFY order_type VARCHAR(40) NOT NULL DEFAULT 'regular'");
            DB::statement('ALTER TABLE orders MODIFY payment_mode VARCHAR(40) NULL');
        }

        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'discount_amount')) {
                $table->decimal('discount_amount', 14, 2)->default(0)->after('total');
            }
            if (! Schema::hasColumn('orders', 'shipping_amount')) {
                $table->decimal('shipping_amount', 14, 2)->default(0)->after('discount_amount');
            }
            if (! Schema::hasColumn('orders', 'vat_amount')) {
                $table->decimal('vat_amount', 14, 2)->default(0)->after('shipping_amount');
            }
        });

        if (Schema::hasTable('customer_complaints') && ! Schema::hasColumn('customer_complaints', 'category')) {
            Schema::table('customer_complaints', function (Blueprint $table) {
                $table->string('category')->nullable()->after('subject');
            });
        }

        $this->seedOptions();
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_master_options');

        Schema::table('orders', function (Blueprint $table) {
            foreach (['vat_amount', 'shipping_amount', 'discount_amount'] as $column) {
                if (Schema::hasColumn('orders', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        if (Schema::hasTable('customer_complaints') && Schema::hasColumn('customer_complaints', 'category')) {
            Schema::table('customer_complaints', function (Blueprint $table) {
                $table->dropColumn('category');
            });
        }
    }

    private function seedOptions(): void
    {
        $now = now();
        $rows = [
            ['kind' => 'order_type', 'code' => 'regular', 'name' => 'Regular', 'reserves_stock' => true, 'billable' => true, 'earns_commission' => true, 'counts_as_return' => false, 'is_locked' => true, 'sort_order' => 10],
            ['kind' => 'order_type', 'code' => 'bulk', 'name' => 'Bulk', 'reserves_stock' => true, 'billable' => true, 'earns_commission' => true, 'counts_as_return' => false, 'is_locked' => true, 'sort_order' => 20],
            ['kind' => 'order_type', 'code' => 'sample', 'name' => 'Sample', 'reserves_stock' => true, 'billable' => false, 'earns_commission' => false, 'counts_as_return' => false, 'is_locked' => true, 'sort_order' => 30],
            ['kind' => 'order_type', 'code' => 'return', 'name' => 'Return', 'reserves_stock' => false, 'billable' => false, 'earns_commission' => false, 'counts_as_return' => true, 'is_locked' => true, 'sort_order' => 40],
            ['kind' => 'payment_method', 'code' => 'cash', 'name' => 'Cash', 'is_credit' => false, 'is_locked' => true, 'sort_order' => 10],
            ['kind' => 'payment_method', 'code' => 'credit', 'name' => 'Credit', 'is_credit' => true, 'is_locked' => true, 'sort_order' => 20],
            ['kind' => 'payment_method', 'code' => 'bkash', 'name' => 'bKash', 'is_credit' => false, 'is_locked' => true, 'sort_order' => 30],
            ['kind' => 'payment_method', 'code' => 'bank_transfer', 'name' => 'Bank transfer', 'is_credit' => false, 'is_locked' => true, 'sort_order' => 40],
            ['kind' => 'complaint_category', 'code' => null, 'name' => 'Quality', 'sort_order' => 10],
            ['kind' => 'complaint_category', 'code' => null, 'name' => 'Delivery', 'sort_order' => 20],
            ['kind' => 'complaint_category', 'code' => null, 'name' => 'Billing', 'sort_order' => 30],
        ];

        foreach ($rows as $row) {
            $exists = DB::table('sales_master_options')
                ->where('kind', $row['kind'])
                ->where('name', $row['name'])
                ->exists();
            if ($exists) {
                continue;
            }
            DB::table('sales_master_options')->insert(array_merge([
                'is_credit' => false,
                'reserves_stock' => true,
                'billable' => true,
                'earns_commission' => false,
                'counts_as_return' => false,
                'is_locked' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ], $row));
        }

        $names = collect();
        if (Schema::hasTable('agents') && Schema::hasColumn('agents', 'district')) {
            DB::table('agents')->whereNotNull('district')->update(['district' => DB::raw('TRIM(district)')]);
            $names = $names->merge(DB::table('agents')->whereNotNull('district')->pluck('district'));
        }
        if (Schema::hasTable('clients') && Schema::hasColumn('clients', 'district')) {
            DB::table('clients')->whereNotNull('district')->update(['district' => DB::raw('TRIM(district)')]);
            $names = $names->merge(DB::table('clients')->whereNotNull('district')->pluck('district'));
        }

        $sort = 10;
        foreach ($names->map(fn ($name) => trim((string) $name))->filter()->unique()->sort()->values() as $name) {
            $exists = DB::table('sales_master_options')
                ->where('kind', 'district')
                ->where('name', $name)
                ->exists();
            if ($exists) {
                continue;
            }
            DB::table('sales_master_options')->insert([
                'kind' => 'district',
                'code' => null,
                'name' => $name,
                'is_credit' => false,
                'reserves_stock' => true,
                'billable' => true,
                'earns_commission' => false,
                'counts_as_return' => false,
                'is_locked' => false,
                'sort_order' => $sort,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $sort += 10;
        }
    }
};
