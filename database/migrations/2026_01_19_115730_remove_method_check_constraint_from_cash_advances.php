<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Drop the check constraint so the column behaves like a simple string/varchar
        // This allows the application validation to decide what's allowed (cheque, online, etc.)
        // SQLite doesn't support DROP CONSTRAINT, so only run this for PostgreSQL
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE cash_advances DROP CONSTRAINT IF EXISTS cash_advances_method_check');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Restore the original constraint if needed (strictly mapping original values)
        // Note: This might fail if data exists that violates it (e.g. 'cheque'), so be careful.
        // We will attempt to restore it for completeness but usually consistent state is better.
        // DB::statement("ALTER TABLE cash_advances ADD CONSTRAINT cash_advances_method_check CHECK (method IN ('cash', 'bank_transfer', 'card', 'other'))");
    }
};
