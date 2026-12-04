<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('assemblies', function (Blueprint $table): void {
            $table->string('name')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('assemblies')->whereNotNull('name')->exists()) {
            throw new RuntimeException('Cannot remove assembly names while named entries exist.');
        }

        Schema::table('assemblies', function (Blueprint $table): void {
            $table->dropColumn('name');
        });
    }
};
