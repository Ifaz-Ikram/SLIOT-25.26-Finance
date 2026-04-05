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
        Schema::create('internal_reimbursements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_detail_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('from_person_id')->constrained('people')->onDelete('cascade');
            $table->foreignId('to_person_id')->constrained('people')->onDelete('cascade');
            $table->bigInteger('amount_cents');
            $table->date('date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('internal_reimbursements');
    }
};
