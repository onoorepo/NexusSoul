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
        Schema::dropIfExists('gemini_api_keys');
        Schema::dropIfExists('gemini_operation_logs');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Not restoring legacy tables as part of decommissioning
    }
};
