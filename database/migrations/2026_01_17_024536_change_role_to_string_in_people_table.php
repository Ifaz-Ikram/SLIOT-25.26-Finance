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
        // Use raw SQL to ensure constraint is dropped and type is changed in Postgres
        // SQLite doesn't support DROP CONSTRAINT, so only run this for PostgreSQL
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE people DROP CONSTRAINT IF EXISTS people_role_check');
        }

        // Change type to varchar (string)
        Schema::table('people', function (Blueprint $table) {
            $table->string('role')->change();
        });

        // 2. Map existing values to new codes
        DB::table('people')->where('role', 'teacher')->update(['role' => 'lic']);
        DB::table('people')->where('role', 'cochair')->update(['role' => 'co_chair']);
        DB::table('people')->where('role', 'finance')->update(['role' => 'finance_lead']);
        // chair remains chair
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Reverse mapping
        DB::table('people')->where('role', 'lic')->update(['role' => 'teacher']);
        DB::table('people')->where('role', 'co_chair')->update(['role' => 'cochair']);
        DB::table('people')->where('role', 'finance_lead')->update(['role' => 'finance']);

        // We can't easily restore the exact check constraint without re-defining the enum,
        // but typically one doesn't revert "Upgrade to String" functionality fully in dev.
        // We will leave it as string.
    }
};
