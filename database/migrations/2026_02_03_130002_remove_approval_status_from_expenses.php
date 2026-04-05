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
        Schema::table('expense_details', function (Blueprint $table) {
            if (Schema::hasColumn('expense_details', 'approval_status')) {
                $table->dropIndex(['approval_status']);
                $table->dropColumn('approval_status');
            }
        });

        Schema::table('expenses', function (Blueprint $table) {
            if (Schema::hasColumn('expenses', 'approval_status')) {
                $table->dropIndex(['approval_status']);
                $table->dropColumn('approval_status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            if (! Schema::hasColumn('expenses', 'approval_status')) {
                $table->enum('approval_status', ['not_required', 'pending', 'approved', 'rejected'])->default('not_required');
                $table->index('approval_status');
            }
        });

        Schema::table('expense_details', function (Blueprint $table) {
            if (! Schema::hasColumn('expense_details', 'approval_status')) {
                $table->enum('approval_status', ['approved', 'pending', 'rejected'])->default('approved');
                $table->index('approval_status');
            }
        });
    }
};
