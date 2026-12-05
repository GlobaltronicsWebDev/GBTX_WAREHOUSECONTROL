<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $validUnits = "'PCS','PC','EACH','UNIT','BOX','METER','CM','MILIMETER','INCH','ROLL','ROLLS','CASE'";
        $driver = DB::getDriverName();

        if (Schema::hasTable('inventory_items')) {
            Schema::table('inventory_items', function (Blueprint $table): void {
                if (Schema::hasColumn('inventory_items', 'unit_of_measurement')) {
                    $table->string('unit_of_measurement', 50)->default('PCS')
                        ->change();
                }
            });

            $this->createTrigger('inventory_items', $validUnits, $driver);
        }

        if (Schema::hasTable('stock_transaction_lines')) {
            Schema::table('stock_transaction_lines', function (Blueprint $table): void {
                if (Schema::hasColumn('stock_transaction_lines', 'unit_of_measurement')) {
                    $table->string('unit_of_measurement', 50)->change();
                }
            });

            $this->createTrigger('stock_transaction_lines', $validUnits, $driver);
        }

        if (Schema::hasTable('delivery_receipt_lines')) {
            Schema::table('delivery_receipt_lines', function (Blueprint $table): void {
                if (Schema::hasColumn('delivery_receipt_lines', 'unit_of_measurement')) {
                    $table->string('unit_of_measurement', 50)->change();
                }
            });

            $this->createTrigger('delivery_receipt_lines', $validUnits, $driver);
        }
    }

    private function createTrigger(string $table, string $validUnits, string $driver): void
    {
        $trigger = 'check_'.$table.'_uom';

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
        if (Schema::hasTable('inventory_items')) {
            DB::statement('DROP TRIGGER IF EXISTS check_inventory_items_uom');
        }

        if (Schema::hasTable('stock_transaction_lines')) {
            DB::statement('DROP TRIGGER IF EXISTS check_stock_transaction_lines_uom');
        }

        if (Schema::hasTable('delivery_receipt_lines')) {
            DB::statement('DROP TRIGGER IF EXISTS check_delivery_receipt_lines_uom');
        }
    }
};
