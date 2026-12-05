<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_items', function (Blueprint $table): void {
            $table->id();
            $table->string('tag_number')->nullable()->index();
            $table->date('date_received')->nullable()->index();
            $table->string('po_sku_number')->nullable()->index();
            $table->string('manufacturer')->nullable()->index();
            $table->string('model_pixel_pitch')->nullable()->index();
            $table->text('item_description');
            $table->string('location')->nullable()->index();
            $table->unsignedBigInteger('warehouse_location_id')->nullable()->index();
            $table->string('unit_of_measurement')->default('PCS');
            $table->integer('on_hand')->nullable();
            $table->integer('total_on_hand')->nullable();
            $table->decimal('per_panel_sqm', 10, 2)->nullable();
            $table->decimal('total_available_sqm', 12, 2)->nullable();
            $table->integer('available_qty')->nullable();
            $table->decimal('available_sqm', 12, 2)->nullable();
            $table->integer('reservation_qty')->nullable();
            $table->text('reservation_project_details')->nullable();
            $table->text('reservation_remarks')->nullable();
            $table->integer('history_qty')->nullable();
            $table->text('history_project')->nullable();
            $table->integer('original_qty')->nullable();
            $table->integer('original_quantity')->nullable();
            $table->integer('status_qty')->nullable();
            $table->string('status_particular')->nullable();
            $table->text('remarks')->nullable();
            $table->string('sub_location')->nullable();
            $table->json('movement_history')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
        
        // Set proper defaults using raw SQL to avoid SQLite syntax issues
        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::statement('UPDATE sqlite_sequence SET seq = 0 WHERE name="inventory_items"');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_items');
    }
};
