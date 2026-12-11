<?php

use App\Models\ContractTemplate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('contract_templates')) {
            Schema::create('contract_templates', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->longText('body_en');
                $table->longText('body_bn');
                $table->boolean('is_default')->default(false);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('employee_contracts') && ! Schema::hasColumn('employee_contracts', 'contract_template_id')) {
            Schema::table('employee_contracts', function (Blueprint $table) {
                $table->foreignId('contract_template_id')
                    ->nullable()
                    ->after('employee_id')
                    ->constrained('contract_templates')
                    ->nullOnDelete();
            });
        }

        $templateId = DB::table('contract_templates')->where('is_default', true)->value('id');
        if (! $templateId) {
            $templateId = DB::table('contract_templates')->insertGetId([
                'name' => 'Standard employment contract',
                'body_en' => ContractTemplate::defaultEnglish(),
                'body_bn' => ContractTemplate::defaultBengali(),
                'is_default' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (Schema::hasColumn('employee_contracts', 'contract_template_id')) {
            DB::table('employee_contracts')
                ->whereNull('contract_template_id')
                ->update(['contract_template_id' => $templateId]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('employee_contracts', 'contract_template_id')) {
            Schema::table('employee_contracts', function (Blueprint $table) {
                $table->dropConstrainedForeignId('contract_template_id');
            });
        }

        Schema::dropIfExists('contract_templates');
    }
};
