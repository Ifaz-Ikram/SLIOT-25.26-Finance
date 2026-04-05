<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('role', 'co_chair')->update(['role' => 'vice_chair']);
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'vice_chair')->update(['role' => 'co_chair']);
    }
};
