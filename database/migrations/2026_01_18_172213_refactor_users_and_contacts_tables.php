<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * This migration:
     * 1. Adds 'role' to users table
     * 2. Migrates role data from people to users (where emails match)
     * 3. Renames 'people' table to 'contacts'
     * 4. Adds 'type' and 'user_id' columns to contacts
     * 5. Drops 'role' and 'phone' from contacts
     * 6. Drops 'password' from users (Google-only auth)
     */
    public function up(): void
    {
        // Step 1: Add role to users table
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->nullable()->after('email');
        });

        // Step 2: Migrate role data from people to users (where emails match)
        DB::statement('
            UPDATE users 
            SET role = (
                SELECT role FROM people 
                WHERE people.email = users.email 
                LIMIT 1
            )
            WHERE EXISTS (
                SELECT 1 FROM people 
                WHERE people.email = users.email
            )
        ');

        // Step 3: Rename people table to contacts
        Schema::rename('people', 'contacts');

        // Step 4: Add type and user_id to contacts, drop role and phone
        Schema::table('contacts', function (Blueprint $table) {
            $table->string('type')->default('member')->after('name');
            $table->foreignId('user_id')->nullable()->after('email')->constrained('users')->nullOnDelete();
        });

        // Step 5: Drop role and phone from contacts
        Schema::table('contacts', function (Blueprint $table) {
            $table->dropColumn(['role', 'phone']);
        });

        // Step 6: Drop password from users (Google-only auth)
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('password');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Restore password to users
        Schema::table('users', function (Blueprint $table) {
            $table->string('password')->nullable()->after('role');
        });

        // Restore role and phone to contacts
        Schema::table('contacts', function (Blueprint $table) {
            $table->string('role')->default('vendor')->after('type');
            $table->string('phone')->nullable()->after('email');
        });

        // Drop type and user_id from contacts
        Schema::table('contacts', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn(['type', 'user_id']);
        });

        // Rename contacts back to people
        Schema::rename('contacts', 'people');

        // Drop role from users
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};
