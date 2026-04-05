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
        // 1. Add budget_line_id to expense_details
        Schema::table('expense_details', function (Blueprint $table) {
            $table->foreignId('budget_line_id')->nullable()->after('expense_id')->constrained('budget_lines')->nullOnDelete();
        });

        // 2. Migrate existing data
        \Illuminate\Support\Facades\DB::statement('
            UPDATE expense_details
            SET budget_line_id = expenses.budget_line_id
            FROM expenses
            WHERE expense_details.expense_id = expenses.id
        ');

        // 3. Drop budget_line_id from expenses
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropForeign(['budget_line_id']);
            $table->dropColumn('budget_line_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // 1. Add budget_line_id back to expenses
        Schema::table('expenses', function (Blueprint $table) {
            $table->foreignId('budget_line_id')->nullable()->constrained('budget_lines')->nullOnDelete();
        });

        // 2. Migrate data back (taking the first detail's budget line as parent's)
        // PostgreSQL update join syntax
        \Illuminate\Support\Facades\DB::statement('
            UPDATE expenses
            SET budget_line_id = expense_details.budget_line_id
            FROM expense_details
            WHERE expenses.id = expense_details.expense_id
        ');

        // 3. Drop budget_line_id from expense_details
        Schema::table('expense_details', function (Blueprint $table) {
            $table->dropForeign(['budget_line_id']);
            $table->dropColumn('budget_line_id');
        });
    }
};
