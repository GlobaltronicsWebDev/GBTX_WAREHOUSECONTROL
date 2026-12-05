<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('stock_transaction_sequences')) {
            Schema::create('stock_transaction_sequences', function (Blueprint $table): void {
                $table->unsignedTinyInteger('id')->primary();
                $table->unsignedBigInteger('last_number');
            });
        }

        if (DB::table('stock_transaction_sequences')->where('id', 1)->exists()) {
            return;
        }

        $lastNumber = 0;

        foreach (DB::table('stock_transactions')->whereNotNull('reference_number')->orderBy('id')->cursor() as $transaction) {
            if (preg_match('/\A(?:SI|SO)-[0-9]{4}-([0-9]{1,18})\z/', $transaction->reference_number, $matches) !== 1) {
                throw new RuntimeException("Cannot initialize the stock sequence: transaction {$transaction->id} has an invalid reference number.");
            }

            $lastNumber = max($lastNumber, (int) $matches[1]);
        }

        DB::table('stock_transaction_sequences')->insert([
            'id' => 1,
            'last_number' => $lastNumber,
        ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('stock_transaction_sequences')) {
            return;
        }

        if (DB::table('stock_transaction_sequences')->where('last_number', '>', 0)->exists()) {
            throw new RuntimeException('Cannot remove the stock transaction sequence after numbers have been allocated.');
        }

        Schema::dropIfExists('stock_transaction_sequences');
    }
};
