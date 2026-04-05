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
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->string('log_name')->default('default');
            $table->text('description');
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('causer_type')->nullable();
            $table->unsignedBigInteger('causer_id')->nullable();
            $table->json('properties')->nullable();
            $table->timestamps();

            // Indexes for filtering
            $table->index(['subject_type', 'subject_id']);
            $table->index(['causer_type', 'causer_id']);
            $table->index('log_name');
            $table->index('created_at');
        });

        // Add performance indexes to existing tables
        Schema::table('expense_details', function (Blueprint $table) {
            $table->index('approval_status');
            $table->index('paid_by_person_id');
            $table->index('date');
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->index('category');
            $table->index('status');
            $table->index('approval_status');
        });

        Schema::table('payment_lines', function (Blueprint $table) {
            $table->index('expense_detail_id');
        });

        Schema::table('cash_advances', function (Blueprint $table) {
            $table->index('person_id');
            $table->index('date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_logs');

        Schema::table('expense_details', function (Blueprint $table) {
            $table->dropIndex(['approval_status']);
            $table->dropIndex(['paid_by_person_id']);
            $table->dropIndex(['date']);
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->dropIndex(['category']);
            $table->dropIndex(['status']);
            $table->dropIndex(['approval_status']);
        });

        Schema::table('payment_lines', function (Blueprint $table) {
            $table->dropIndex(['expense_detail_id']);
        });

        Schema::table('cash_advances', function (Blueprint $table) {
            $table->dropIndex(['person_id']);
            $table->dropIndex(['date']);
        });
    }
};
