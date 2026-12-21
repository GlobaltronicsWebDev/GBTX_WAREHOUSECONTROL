<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_shipment_sequences', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->unsignedBigInteger('last_number')->default(0);
        });
        DB::table('import_shipment_sequences')->insert(['id' => 1, 'last_number' => 0]);

        Schema::create('import_shipments', function (Blueprint $table): void {
            $table->id();
            $table->string('reference_number', 40)->unique();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('purchase_order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('stock_transaction_id')->nullable()->unique('imports_stock_tx_unique')
                ->constrained('stock_transactions')->nullOnDelete();
            $table->string('supplier_name');
            $table->string('shipment_mode', 20)->default('sea');
            $table->string('bill_of_lading')->nullable();
            $table->string('supplier_invoice_number')->nullable();
            $table->string('origin')->nullable();
            $table->date('departure_date')->nullable();
            $table->date('eta')->nullable();
            $table->date('arrival_date')->nullable();
            $table->char('currency_code', 3)->default('USD');
            $table->decimal('exchange_rate', 12, 6)->default(1);
            $table->string('status', 30)->default('draft');
            $table->string('customs_reference')->nullable();
            $table->date('customs_filed_at')->nullable();
            $table->date('customs_cleared_at')->nullable();
            $table->string('received_by')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'eta', 'id'], 'imports_status_eta_idx');
            $table->index(['project_id', 'id'], 'imports_project_idx');
        });

        Schema::create('import_shipment_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('import_shipment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->constrained()->restrictOnDelete();
            $table->string('product_sku')->nullable();
            $table->string('product_name');
            $table->string('unit_of_measurement', 50);
            $table->unsignedInteger('quantity');
            $table->decimal('invoice_unit_cost', 14, 4)->default(0);
            $table->decimal('allocated_cost_php', 14, 2)->default(0);
            $table->decimal('landed_unit_cost_php', 14, 4)->default(0);
            $table->timestamps();

            $table->unique(['import_shipment_id', 'inventory_item_id'], 'imports_line_item_unique');
        });

        Schema::create('import_shipment_costs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('import_shipment_id')->constrained()->cascadeOnDelete();
            $table->string('category', 30);
            $table->string('description');
            $table->decimal('amount_php', 14, 2);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['import_shipment_id', 'category'], 'imports_cost_category_idx');
        });

        Schema::create('import_shipment_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('import_shipment_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 30);
            $table->string('original_name');
            $table->string('file_path');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['import_shipment_id', 'id'], 'imports_documents_idx');
        });

        Schema::create('import_shipment_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('import_shipment_id')->constrained()->cascadeOnDelete();
            $table->string('action', 40);
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30)->nullable();
            $table->text('description')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['import_shipment_id', 'id'], 'imports_events_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_shipment_events');
        Schema::dropIfExists('import_shipment_documents');
        Schema::dropIfExists('import_shipment_costs');
        Schema::dropIfExists('import_shipment_lines');
        Schema::dropIfExists('import_shipments');
        Schema::dropIfExists('import_shipment_sequences');
    }
};
