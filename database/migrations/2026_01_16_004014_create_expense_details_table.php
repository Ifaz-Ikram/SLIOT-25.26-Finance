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
        Schema::create('expense_details', function (Blueprint $table) {
            $table->id();
            $table->string('detail_code')->unique();
            $table->foreignId('expense_id')->constrained('expenses')->cascadeOnDelete();
            $table->date('date')->nullable();
            $table->text('description');
            $table->bigInteger('amount_cents');
            $table->foreignId('paid_by_person_id')->constrained('people');
            $table->string('vendor_name')->nullable();
            $table->enum('vendor_payment_method', ['cash', 'bank_transfer', 'card', 'online', 'other'])->nullable();
            $table->text('notes')->nullable();
            $table->string('receipt_drive_file_id')->nullable();
            $table->string('receipt_drive_folder_id')->nullable();
            $table->timestamps();

            $table->index('detail_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expense_details');
    }
};
