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
            Schema::create('manufacturing_master_options', function (Blueprint $table) {
                $table->id();
                $table->string('kind', 20);
                $table->string('name');
                $table->unsignedInteger('capacity')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();

                $table->unique(['kind', 'name']);
            });
        }

        $this->seedLines();
        $this->seedShifts();
        $this->seedMenu();
    }

    public function down(): void
    {
        DB::table('menu_items')->where('path', '/admin/manufacturing-master')->delete();
        Schema::dropIfExists('manufacturing_master_options');
    }

    private function seedLines(): void
    {
        $defaults = [
            'Line 1' => 50000,
            'Line 2' => 40000,
        ];

        $fromRuns = Schema::hasTable('production_runs')
            ? DB::table('production_runs')->whereNotNull('line')->where('line', '!=', '')->distinct()->pluck('line')
            : collect();

        $names = collect(array_keys($defaults))->merge($fromRuns)->map(fn ($name) => trim((string) $name))->filter()->unique()->values();

        foreach ($names as $index => $name) {
            $exists = DB::table('manufacturing_master_options')
                ->where('kind', 'line')
                ->where('name', $name)
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('manufacturing_master_options')->insert([
                'kind' => 'line',
                'name' => $name,
                'capacity' => $defaults[$name] ?? null,
                'sort_order' => ($index + 1) * 10,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function seedShifts(): void
    {
        $defaults = ['Morning', 'Evening', 'Night'];
        $fromRuns = Schema::hasTable('production_runs')
            ? DB::table('production_runs')->whereNotNull('shift')->where('shift', '!=', '')->distinct()->pluck('shift')
            : collect();

        $names = collect($defaults)->merge($fromRuns)->map(fn ($name) => trim((string) $name))->filter()->unique()->values();

        foreach ($names as $index => $name) {
            $exists = DB::table('manufacturing_master_options')
                ->where('kind', 'shift')
                ->where('name', $name)
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('manufacturing_master_options')->insert([
                'kind' => 'shift',
                'name' => $name,
                'capacity' => null,
                'sort_order' => ($index + 1) * 10,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function seedMenu(): void
    {
        if (! Schema::hasTable('menu_items')) {
            return;
        }

        if (DB::table('menu_items')->where('path', '/admin/manufacturing-master')->exists()) {
            return;
        }

        $sibling = DB::table('menu_items')->where('path', '/admin/production')->first();
        if (! $sibling) {
            return;
        }

        $position = ((int) DB::table('menu_items')->where('parent_id', $sibling->parent_id)->max('position')) + 1;

        DB::table('menu_items')->insert([
            'menu_group_id' => $sibling->menu_group_id,
            'parent_id' => $sibling->parent_id,
            'name' => 'Manufacturing master',
            'path' => '/admin/manufacturing-master',
            'permission' => 'manufacturing.manage',
            'position' => $position,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
