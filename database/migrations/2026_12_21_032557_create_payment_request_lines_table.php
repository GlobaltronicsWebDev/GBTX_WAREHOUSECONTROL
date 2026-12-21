<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('payment_request_lines')) {
            Schema::create('payment_request_lines', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('payment_request_id')->constrained()->cascadeOnDelete();
                $table->foreignId('purchase_order_line_id')->constrained()->restrictOnDelete();
                $table->decimal('amount', 12, 2);
                $table->timestamps();
            });
        }

        if (! Schema::hasIndex('payment_request_lines', ['payment_request_id', 'purchase_order_line_id'], 'unique')) {
            Schema::table('payment_request_lines', function (Blueprint $table): void {
                $table->unique(
                    ['payment_request_id', 'purchase_order_line_id'],
                    'pr_lines_payment_po_line_unique',
                );
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_request_lines');
    }
};
