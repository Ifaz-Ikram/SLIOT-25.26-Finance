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
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('paid_from_person_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            // Revert changes is complicated due to existing nulls, but for logic we assume it was not null
            // We can't easily revert without data loss or default value, so we'll leave it or try:
            DB::statement('UPDATE payments SET paid_from_person_id = (SELECT id FROM people LIMIT 1) WHERE paid_from_person_id IS NULL');
            $table->foreignId('paid_from_person_id')->nullable(false)->change();
        });
    }
};
