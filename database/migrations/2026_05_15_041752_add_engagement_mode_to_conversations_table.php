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
        if (!Schema::hasColumn('conversations', 'engagement_mode')) {
            Schema::table('conversations', function (Blueprint $table) {
                $table->enum('engagement_mode', ['auto', 'manual', 'copilot', 'gatekeeper'])->default('manual')->after('status');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            if (Schema::hasColumn('conversations', 'engagement_mode')) {
                $table->dropColumn('engagement_mode');
            }
        });
    }
};
