<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Approval Rule (to implement later):
     * - Adding a detail requires approval if (sum(detail.amount_cents for expense) + new_detail.amount_cents) > budget_line.allocated_cents
     * - If expense has no budget_line, then approval_status stays not_required
     */
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('expense_code')->unique();
            $table->foreignId('budget_line_id')->nullable()->constrained('budget_lines')->nullOnDelete();
            $table->string('category');
            $table->string('title');
            $table->text('description')->nullable();
            $table->bigInteger('expected_cents')->nullable();
            $table->bigInteger('finalised_cents')->nullable();
            $table->enum('status', ['draft', 'ongoing', 'done', 'closed'])->default('draft');
            $table->enum('approval_status', ['not_required', 'pending', 'approved', 'rejected'])->default('not_required');
            $table->timestamps();

            $table->index('expense_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
