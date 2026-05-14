<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Approval Requests for Gatekeeper mode
        Schema::create('approval_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->onDelete('cascade');
            $table->text('proposed_response');
            $table->enum('status', ['pending', 'approved', 'rejected', 'edited'])->default('pending');
            $table->text('admin_feedback')->nullable();
            $table->timestamps();
        });

        // AI Suggestions for Copilot mode
        Schema::create('copilot_suggestions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->onDelete('cascade');
            $table->json('suggestions'); // Stores multiple AI response options
            $table->json('analysis')->nullable(); // Stores sentiment or context analysis
            $table->timestamps();
        });

        // Autonomous Agent Tasks
        Schema::create('agent_tasks', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description');
            $table->enum('status', ['pending', 'processing', 'completed', 'failed'])->default('pending');
            $table->json('execution_logs')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        // Vector Memory Sync Table
        Schema::create('memory_embeddings_sync', function (Blueprint $table) {
            $table->id();
            $table->string('entity_type'); // e.g., 'contact', 'rule', 'conversation'
            $table->unsignedBigInteger('entity_id');
            $table->string('pinecone_vector_id')->index();
            $table->text('raw_content');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('memory_embeddings_sync');
        Schema::dropIfExists('agent_tasks');
        Schema::dropIfExists('copilot_suggestions');
        Schema::dropIfExists('approval_requests');
    }
};
