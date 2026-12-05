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
            $table->integer('on_hand')->default(0);
            $table->integer('total_on_hand')->default(0);
            $table->decimal('per_panel_sqm', 10, 2)->default(0);
            $table->decimal('total_available_sqm', 12, 2)->default(0);
            $table->integer('available_qty')->default(0);
            $table->decimal('available_sqm', 12, 2)->default(0);
            $table->integer('reservation_qty')->default(0);
            $table->text('reservation_project_details')->nullable();
            $table->integer('history_qty')->default(0);
            $table->text('history_project')->nullable();
            $table->integer('original_qty')->default(0);
            $table->integer('status_qty')->default(0);
            $table->string('status_particular')->nullable();
            $table->text('remarks')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_items');
    }
};
