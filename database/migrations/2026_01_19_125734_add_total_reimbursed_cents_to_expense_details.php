<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('expense_details', function (Blueprint $table) {
            $table->bigInteger('total_reimbursed_cents')->default(0)->after('amount_cents');
        });

        // Backfill existing data
        // SQLite doesn't support table aliases in UPDATE statements the same way PostgreSQL does
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('
                UPDATE expense_details ed
                SET total_reimbursed_cents = COALESCE((
                    SELECT SUM(amount_cents)
                    FROM internal_reimbursements ir
                    WHERE ir.expense_detail_id = ed.id
                ), 0)
            ');
        } else {
            // SQLite syntax without table alias
            DB::statement('
                UPDATE expense_details
                SET total_reimbursed_cents = COALESCE((
                    SELECT SUM(amount_cents)
                    FROM internal_reimbursements
                    WHERE internal_reimbursements.expense_detail_id = expense_details.id
                ), 0)
            ');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expense_details', function (Blueprint $table) {
            $table->dropColumn('total_reimbursed_cents');
        });
    }
};
