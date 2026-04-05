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
        Schema::table('budget_lines', function (Blueprint $table) {
            if (Schema::hasColumn('budget_lines', 'phase')) {
                $table->dropColumn('phase');
            }
            $table->foreignId('phase_id')->nullable()->after('name')->constrained('phases')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('budget_lines', function (Blueprint $table) {
            $table->dropForeign(['phase_id']);
            $table->dropColumn('phase_id');
            $table->unsignedTinyInteger('phase')->nullable()->after('name')->comment('1=Prep, 2=Workshop, 3=Finale');
        });
    }
};
