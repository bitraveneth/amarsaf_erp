<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('logistics_master_options')) {
            Schema::create('logistics_master_options', function (Blueprint $table) {
                $table->id();
                $table->string('kind', 40);
                $table->string('code', 40)->nullable();
                $table->string('name');
                $table->foreignId('parent_id')->nullable()->constrained('logistics_master_options')->nullOnDelete();
                $table->string('behavior', 20)->nullable();
                $table->boolean('is_locked')->default(false);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
                $table->index('kind');
            });
        }

        if (Schema::hasTable('delivery_routes') && ! Schema::hasColumn('delivery_routes', 'area')) {
            Schema::table('delivery_routes', function (Blueprint $table) {
                $table->string('area')->nullable()->after('zone');
            });
        }

        if (Schema::getConnection()->getDriverName() === 'mysql' && Schema::hasTable('deliveries')) {
            DB::statement("ALTER TABLE deliveries MODIFY status VARCHAR(40) NOT NULL DEFAULT 'scheduled'");
        }

        $this->seedStatuses();
        $this->seedPlaces();
    }

    public function down(): void
    {
        if (Schema::hasTable('delivery_routes') && Schema::hasColumn('delivery_routes', 'area')) {
            Schema::table('delivery_routes', function (Blueprint $table) {
                $table->dropColumn('area');
            });
        }

        Schema::dropIfExists('logistics_master_options');
    }

    private function seedStatuses(): void
    {
        $statuses = [
            ['scheduled', 'Scheduled', 'waiting', 10],
            ['in_transit', 'In transit', 'on_road', 20],
            ['delivered', 'Delivered', 'delivered', 30],
            ['exception', 'Exception', 'problem', 40],
        ];

        foreach ($statuses as [$code, $name, $behavior, $sort]) {
            $exists = DB::table('logistics_master_options')
                ->where('kind', 'status')
                ->where('code', $code)
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('logistics_master_options')->insert([
                'kind' => 'status',
                'code' => $code,
                'name' => $name,
                'behavior' => $behavior,
                'is_locked' => true,
                'sort_order' => $sort,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function seedPlaces(): void
    {
        if (Schema::hasTable('sales_master_options')) {
            $districts = DB::table('sales_master_options')->where('kind', 'district')->orderBy('name')->pluck('name');
            foreach ($districts as $name) {
                $this->ensureDistrict((string) $name);
            }
        }

        if (Schema::hasTable('agents') && Schema::hasColumn('agents', 'zone')) {
            $pairs = DB::table('agents')
                ->select('zone', 'area')
                ->whereNotNull('zone')
                ->where('zone', '!=', '')
                ->distinct()
                ->get();

            foreach ($pairs as $pair) {
                $districtId = $this->ensureDistrict((string) $pair->zone);
                if ($districtId && filled($pair->area)) {
                    $this->ensureArea($districtId, (string) $pair->area);
                }
            }
        }

        if (! Schema::hasTable('delivery_routes')) {
            return;
        }

        $routes = DB::table('delivery_routes')->select('id', 'zone', 'area')->get();
        foreach ($routes as $route) {
            [$district, $area] = $this->splitPlace($route->zone, $route->area ?? null);
            if ($district === null) {
                continue;
            }

            $districtId = $this->ensureDistrict($district);
            if ($districtId && $area !== null) {
                $this->ensureArea($districtId, $area);
            }

            if ($route->zone !== $district || ($route->area ?? null) !== $area) {
                DB::table('delivery_routes')->where('id', $route->id)->update([
                    'zone' => $district,
                    'area' => $area,
                ]);
            }
        }
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function splitPlace(?string $zone, ?string $area): array
    {
        $zone = trim((string) $zone);
        $area = trim((string) $area);

        if ($area === '') {
            $area = null;
        }

        if ($zone === '') {
            return [null, $area];
        }

        foreach ([' — ', ' - '] as $separator) {
            if ($area === null && str_contains($zone, $separator)) {
                [$zone, $area] = array_map('trim', explode($separator, $zone, 2));
                $area = $area === '' ? null : $area;
                break;
            }
        }

        return [$zone === '' ? null : $zone, $area];
    }

    private function ensureDistrict(string $name): ?int
    {
        $name = trim($name);
        if ($name === '') {
            return null;
        }

        $existing = DB::table('logistics_master_options')
            ->where('kind', 'district')
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->value('id');

        if ($existing) {
            return (int) $existing;
        }

        return (int) DB::table('logistics_master_options')->insertGetId([
            'kind' => 'district',
            'code' => $this->uniqueCode('district', $name),
            'name' => $name,
            'sort_order' => ((int) DB::table('logistics_master_options')->where('kind', 'district')->max('sort_order')) + 10,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function ensureArea(int $districtId, string $name): void
    {
        $name = trim($name);
        if ($name === '') {
            return;
        }

        $exists = DB::table('logistics_master_options')
            ->where('kind', 'area')
            ->where('parent_id', $districtId)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->exists();

        if ($exists) {
            return;
        }

        DB::table('logistics_master_options')->insert([
            'kind' => 'area',
            'code' => $this->uniqueCode('area', $name),
            'name' => $name,
            'parent_id' => $districtId,
            'sort_order' => ((int) DB::table('logistics_master_options')->where('kind', 'area')->where('parent_id', $districtId)->max('sort_order')) + 10,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function uniqueCode(string $kind, string $name): string
    {
        $base = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', Str::upper($name)) ?? '', 0, 4));
        if ($base === '') {
            $base = 'X';
        }

        $code = $base;
        $suffix = 2;
        while (DB::table('logistics_master_options')->where('kind', $kind)->where('code', $code)->exists()) {
            $code = $base.$suffix;
            $suffix++;
        }

        return $code;
    }
};
