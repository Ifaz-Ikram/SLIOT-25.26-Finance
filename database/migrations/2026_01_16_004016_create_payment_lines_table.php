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
        Schema::create('payment_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
            $table->foreignId('expense_detail_id')->constrained('expense_details')->cascadeOnDelete();
            $table->bigInteger('amount_cents');
            $table->timestamps();

            // Constraint: amount_cents > 0 (enforced at application level)
            // One allocation per detail per payment
            $table->unique(['payment_id', 'expense_detail_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_lines');
    }
};
