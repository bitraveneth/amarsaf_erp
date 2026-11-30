<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addInstrumentColumns('salary_distributions', 'payment_account_key');
        $this->addInstrumentColumns('bill_payments', 'method');
        $this->addInstrumentColumns('logistics_bill_payments', 'method');
        $this->addInstrumentColumns('agent_commission_settlements', 'payment_reference');
        $this->addInstrumentColumns('campaigns', 'cost');
        $this->addInstrumentColumns('customer_gifts', 'amount');
        $this->addInstrumentColumns('fleet_recurring_charges', 'payment_account_key');
        $this->addInstrumentColumns('expense_categories', 'default_payment_account_key', 'default_payment_instrument_id');
    }

    public function down(): void
    {
        $this->dropInstrumentColumns('salary_distributions');
        $this->dropInstrumentColumns('bill_payments');
        $this->dropInstrumentColumns('logistics_bill_payments');
        $this->dropInstrumentColumns('agent_commission_settlements');
        $this->dropInstrumentColumns('campaigns');
        $this->dropInstrumentColumns('customer_gifts');
        $this->dropInstrumentColumns('fleet_recurring_charges');
        $this->dropInstrumentColumns('expense_categories', 'default_payment_instrument_id', dropAccountKey: false);
    }

    protected function addInstrumentColumns(string $table, string $after, string $instrumentColumn = 'payment_instrument_id'): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($table, $after, $instrumentColumn) {
            if (! Schema::hasColumn($table, 'payment_account_key') && $table !== 'expense_categories') {
                $blueprint->string('payment_account_key', 100)->nullable()->after($after);
                $after = 'payment_account_key';
            }

            if (! Schema::hasColumn($table, $instrumentColumn)) {
                $blueprint->foreignId($instrumentColumn)
                    ->nullable()
                    ->after($after)
                    ->constrained('payment_instruments')
                    ->nullOnDelete();
            }
        });
    }

    protected function dropInstrumentColumns(
        string $table,
        string $instrumentColumn = 'payment_instrument_id',
        bool $dropAccountKey = true
    ): void {
        if (! Schema::hasTable($table)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($table, $instrumentColumn, $dropAccountKey) {
            if (Schema::hasColumn($table, $instrumentColumn)) {
                $blueprint->dropConstrainedForeignId($instrumentColumn);
            }
            if ($dropAccountKey && Schema::hasColumn($table, 'payment_account_key') && ! in_array($table, [
                'salary_distributions',
                'fleet_recurring_charges',
                'expense_categories',
            ], true)) {
                $blueprint->dropColumn('payment_account_key');
            }
        });
    }
};
