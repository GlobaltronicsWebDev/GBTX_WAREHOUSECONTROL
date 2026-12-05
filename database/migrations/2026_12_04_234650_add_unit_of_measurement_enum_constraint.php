<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $validUnits = "'PCS','PC','EACH','UNIT','BOX','METER','CM','MILIMETER','INCH','ROLL','ROLLS','CASE'";

        if (Schema::hasTable('inventory_items')) {
            if (DB::getDriverName() !== 'sqlite') {
                Schema::table('inventory_items', function (Blueprint $table) use ($validUnits): void {
                    if (Schema::hasColumn('inventory_items', 'unit_of_measurement')) {
                        $table->string('unit_of_measurement', 50)->default('PCS')
                            ->change();
                    }
                });

                DB::statement("
                    CREATE TRIGGER IF NOT EXISTS check_inventory_items_uom
                    BEFORE INSERT ON inventory_items
                    FOR EACH ROW
                    WHEN NOT ({$validUnits}) GLOB NEW.unit_of_measurement
                    BEGIN
                        SELECT RAISE(ABORT, 'Invalid unit of measurement');
                    END
                ");
            }
        }

        if (Schema::hasTable('stock_transaction_lines')) {
            if (DB::getDriverName() !== 'sqlite') {
                Schema::table('stock_transaction_lines', function (Blueprint $table) use ($validUnits): void {
                    if (Schema::hasColumn('stock_transaction_lines', 'unit_of_measurement')) {
                        $table->string('unit_of_measurement', 50)->change();
                    }
                });

                DB::statement("
                    CREATE TRIGGER IF NOT EXISTS check_stock_transaction_lines_uom
                    BEFORE INSERT ON stock_transaction_lines
                    FOR EACH ROW
                    WHEN NOT ({$validUnits}) GLOB NEW.unit_of_measurement
                    BEGIN
                        SELECT RAISE(ABORT, 'Invalid unit of measurement');
                    END
                ");
            }
        }

        if (Schema::hasTable('delivery_receipt_lines')) {
            if (DB::getDriverName() !== 'sqlite') {
                Schema::table('delivery_receipt_lines', function (Blueprint $table) use ($validUnits): void {
                    if (Schema::hasColumn('delivery_receipt_lines', 'unit_of_measurement')) {
                        $table->string('unit_of_measurement', 50)->change();
                    }
                });

                DB::statement("
                    CREATE TRIGGER IF NOT EXISTS check_delivery_receipt_lines_uom
                    BEFORE INSERT ON delivery_receipt_lines
                    FOR EACH ROW
                    WHEN NOT ({$validUnits}) GLOB NEW.unit_of_measurement
                    BEGIN
                        SELECT RAISE(ABORT, 'Invalid unit of measurement');
                    END
                ");
            }
        }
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
