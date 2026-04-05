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
        Schema::create('cash_advances', function (Blueprint $table) {
            $table->id();
            $table->string('advance_ref')->unique();
            $table->foreignId('person_id')->constrained('people');
            $table->date('date');
            $table->bigInteger('amount_cents');
            $table->enum('method', ['cash', 'bank_transfer', 'card', 'other']);
            $table->string('proof_drive_file_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('advance_ref');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cash_advances');
    }
};
