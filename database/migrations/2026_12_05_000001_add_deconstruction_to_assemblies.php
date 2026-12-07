<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assemblies', function (Blueprint $table): void {
            $table->foreignId('deconstructed_by')->nullable()->after('released_by')->constrained('users')->nullOnDelete();
            $table->timestamp('deconstructed_at')->nullable()->after('released_at');
            $table->foreignId('reverse_stock_out_id')->nullable()->after('stock_in_id')->unique()->constrained('stock_transactions')->restrictOnDelete();
            $table->foreignId('reverse_stock_in_id')->nullable()->after('reverse_stock_out_id')->unique()->constrained('stock_transactions')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('assemblies', function (Blueprint $table): void {
            $table->dropForeignIdFor('deconstructed_by');
            $table->dropColumn(['deconstructed_by', 'deconstructed_at', 'reverse_stock_out_id', 'reverse_stock_in_id']);
        });
    }
};
