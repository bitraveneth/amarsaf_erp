<?php

use App\Models\AgentMasterOption;
use App\Support\AgentNumber;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('agent_master_options')) {
            Schema::create('agent_master_options', function (Blueprint $table) {
                $table->id();
                $table->string('kind', 40);
                $table->string('code', 40)->nullable();
                $table->string('name');
                $table->boolean('can_have_children')->default(false);
                $table->boolean('earns_commission')->default(true);
                $table->boolean('allows_credit')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
                $table->unique(['kind', 'name']);
                $table->unique(['kind', 'code']);
            });
        }

        if (Schema::getConnection()->getDriverName() === 'mysql' && Schema::hasColumn('agents', 'channel')) {
            DB::statement("ALTER TABLE agents MODIFY channel VARCHAR(40) NOT NULL DEFAULT 'distributor'");
        }

        $this->seedCategories();
        $this->seedNames(AgentMasterOption::ZONE, 'zone');
        $this->seedNames(AgentMasterOption::AREA, 'area');
        $this->assignMissingNumbers();
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_master_options');
    }

    private function seedCategories(): void
    {
        $rows = [
            ['code' => 'distributor', 'name' => 'Distributor', 'can_have_children' => true, 'sort_order' => 10],
            ['code' => 'dealer', 'name' => 'Dealer', 'can_have_children' => true, 'sort_order' => 20],
            ['code' => 'sub_dealer', 'name' => 'Sub-dealer', 'can_have_children' => false, 'sort_order' => 30],
        ];

        foreach ($rows as $row) {
            AgentMasterOption::query()->firstOrCreate(
                ['kind' => AgentMasterOption::CATEGORY, 'code' => $row['code']],
                [
                    'name' => $row['name'],
                    'can_have_children' => $row['can_have_children'],
                    'earns_commission' => true,
                    'allows_credit' => true,
                    'sort_order' => $row['sort_order'],
                ]
            );
        }
    }

    private function seedNames(string $kind, string $column): void
    {
        if (! Schema::hasColumn('agents', $column)) {
            return;
        }

        $names = DB::table('agents')
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->distinct()
            ->orderBy($column)
            ->pluck($column);

        $sort = 10;
        foreach ($names as $name) {
            $name = trim((string) $name);
            if ($name === '') {
                continue;
            }

            $exists = AgentMasterOption::query()->where('kind', $kind)->where('name', $name)->exists();
            if ($exists) {
                continue;
            }

            AgentMasterOption::query()->create([
                'kind' => $kind,
                'code' => AgentMasterOption::uniqueCode($kind, $name),
                'name' => $name,
                'can_have_children' => false,
                'earns_commission' => false,
                'allows_credit' => false,
                'sort_order' => $sort,
            ]);
            $sort += 10;
        }
    }

    private function assignMissingNumbers(): void
    {
        DB::table('agents')
            ->where(function ($query) {
                $query->whereNull('special_code')->orWhere('special_code', '');
            })
            ->orderBy('id')
            ->select(['id', 'zone', 'area', 'location_code'])
            ->get()
            ->each(function ($agent) {
                $number = AgentNumber::next($agent->zone, $agent->area);
                DB::table('agents')->where('id', $agent->id)->update([
                    'special_code' => $number,
                    'location_code' => filled($agent->location_code) ? $agent->location_code : $number,
                ]);
            });
    }
};
