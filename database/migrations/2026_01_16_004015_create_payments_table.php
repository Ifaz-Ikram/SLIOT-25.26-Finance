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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_ref')->unique();
            $table->date('date')->nullable();
            $table->foreignId('paid_from_person_id')->constrained('people'); // who reimbursed (finance/teacher)
            $table->enum('method', ['cash', 'bank_transfer', 'card', 'other']);
            $table->string('proof_drive_file_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('payment_ref');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
