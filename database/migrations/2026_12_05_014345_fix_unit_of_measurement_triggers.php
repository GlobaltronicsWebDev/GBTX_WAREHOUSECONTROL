<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $validUnits = "'PCS','PC','EACH','UNIT','BOX','METER','CM','MILIMETER','INCH','ROLL','ROLLS','CASE'";
        $driver = DB::getDriverName();

        foreach ([
            'inventory_items',
            'stock_transaction_lines',
            'delivery_receipt_lines',
        ] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $trigger = 'check_'.$table.'_uom';

            $this->createTrigger($table, $trigger, $validUnits, $driver);
        }
    }

    private function createTrigger(string $table, string $trigger, string $validUnits, string $driver): void
    {
        DB::statement("DROP TRIGGER IF EXISTS {$trigger}");

        if ($driver === 'sqlite') {
            DB::statement("
                CREATE TRIGGER {$trigger}
                BEFORE INSERT ON {$table}
                FOR EACH ROW
                WHEN NEW.unit_of_measurement IS NULL
                    OR NEW.unit_of_measurement NOT IN ({$validUnits})
                BEGIN
                    SELECT RAISE(ABORT, 'Invalid unit of measurement');
                END
            ");

            return;
        }

        DB::statement("
            CREATE TRIGGER {$trigger}
            BEFORE INSERT ON {$table}
            FOR EACH ROW
            BEGIN
                IF NEW.unit_of_measurement IS NULL
                    OR NEW.unit_of_measurement NOT IN ({$validUnits}) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid unit of measurement';
                END IF;
            END
        ");
    }

    public function down(): void
    {
        foreach ([
            'inventory_items',
            'stock_transaction_lines',
            'delivery_receipt_lines',
        ] as $table) {
            DB::statement('DROP TRIGGER IF EXISTS check_'.$table.'_uom');
        }
    }
};
