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
        Schema::table('expense_files', function (Blueprint $table) {
            $table->timestamp('budget_line_shortcuts_at')->nullable()->after('mime_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expense_files', function (Blueprint $table) {
            $table->dropColumn('budget_line_shortcuts_at');
        });
    }
};
