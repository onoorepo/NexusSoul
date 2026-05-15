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
        // 1. Fix Gemini API Keys last_error column (only if table exists)
        if (Schema::hasTable('gemini_api_keys')) {
            Schema::table('gemini_api_keys', function (Blueprint $table) {
                $table->text('last_error')->nullable()->change();
            });
        }

        // 2. Upgrade agent_tasks table
        Schema::table('agent_tasks', function (Blueprint $table) {
            if (!Schema::hasColumn('agent_tasks', 'current_step')) {
                $table->integer('current_step')->default(0);
            }
            if (!Schema::hasColumn('agent_tasks', 'is_paused')) {
                $table->boolean('is_paused')->default(false);
            }
            if (!Schema::hasColumn('agent_tasks', 'retry_count')) {
                $table->integer('retry_count')->default(0);
            }
        });

        // 3. Create agent_task_steps table
        if (!Schema::hasTable('agent_task_steps')) {
            Schema::create('agent_task_steps', function (Blueprint $table) {
                $table->id();
                $table->foreignId('task_id')->constrained('agent_tasks')->onDelete('cascade');
                $table->integer('step_number');
                $table->string('type'); // THINKING, TOOL_CALL, TOOL_RESULT
                $table->longText('content');
                $table->timestamps();
            });
        }

        // 4. Create mission_registries table
        if (!Schema::hasTable('mission_registries')) {
            Schema::create('mission_registries', function (Blueprint $table) {
                $table->id();
                $table->foreignId('task_id')->constrained('agent_tasks')->onDelete('cascade');
                $table->string('event_type'); // INFO, ERROR, SYSTEM, ADMIN
                $table->text('message');
                $table->json('metadata')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mission_registries');
        Schema::dropIfExists('agent_task_steps');
        
        Schema::table('agent_tasks', function (Blueprint $table) {
            $table->dropColumn(['current_step', 'is_paused', 'retry_count']);
        });

        // Only drop the column change if the table exists
        if (Schema::hasTable('gemini_api_keys')) {
            Schema::table('gemini_api_keys', function (Blueprint $table) {
                $table->string('last_error')->nullable()->change();
            });
        }
    }
};
