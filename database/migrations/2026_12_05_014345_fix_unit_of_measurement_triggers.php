<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $validUnits = "'PCS','PC','EACH','UNIT','BOX','METER','CM','MILIMETER','INCH','ROLL','ROLLS','CASE'";

        foreach ([
            'inventory_items',
            'stock_transaction_lines',
            'delivery_receipt_lines',
        ] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $trigger = 'check_'.$table.'_uom';

            DB::statement("DROP TRIGGER IF EXISTS {$trigger}");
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
        }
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
