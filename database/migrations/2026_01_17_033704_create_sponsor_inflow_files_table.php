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
        Schema::create('sponsor_inflow_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sponsor_inflow_id')->constrained()->onDelete('cascade');
            $table->string('drive_file_id');
            $table->string('drive_folder_id')->nullable();
            $table->string('file_name');
            $table->string('mime_type')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sponsor_inflow_files');
    }
};
