<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Adds approval_status to expense_details for detail-level approval.
     * - approved: can be reimbursed
     * - pending: requires approval (over budget)
     * - rejected: cannot be reimbursed
     */
    public function up(): void
    {
        Schema::table('expense_details', function (Blueprint $table) {
            $table->enum('approval_status', ['approved', 'pending', 'rejected'])
                ->default('approved')
                ->after('notes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expense_details', function (Blueprint $table) {
            $table->dropColumn('approval_status');
        });
    }
};
