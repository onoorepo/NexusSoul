<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Contacts Table
        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->string('phone_number')->unique();
            $table->string('name')->nullable();
            $table->string('secondary_phone')->nullable();
            $table->string('whatsapp_id')->nullable();
            $table->string('email')->nullable();
            $table->enum('sensitivity_level', ['low', 'medium', 'high'])->default('low');
            $table->enum('engagement_mode', ['auto', 'manual', 'copilot', 'gatekeeper'])->default('auto');
            $table->json('metadata')->nullable();
            $table->json('social_handles')->nullable();
            $table->json('preferences')->nullable();
            $table->json('character_traits')->nullable();
            $table->json('events')->nullable();
            $table->json('memories')->nullable();
            $table->json('rules')->nullable();
            $table->json('notes')->nullable();
            $table->boolean('is_blocked')->default(false);
            $table->boolean('notifications_muted')->default(false);
            $table->timestamps();
        });

        // Conversations Table
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contact_id')->constrained()->onDelete('cascade');
            $table->enum('status', ['active', 'archived', 'awaiting_approval'])->default('active');
            $table->enum('current_mode', ['auto', 'manual', 'copilot', 'gatekeeper'])->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->boolean('is_pinned')->default(false);
            $table->integer('unread_count')->default(0);
            $table->timestamps();
        });

        // Messages Table
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->onDelete('cascade');
            $table->string('remote_id')->nullable();
            $table->enum('sender_type', ['contact', 'agent', 'admin']);
            $table->text('body');
            $table->text('reasoning')->nullable();
            $table->boolean('is_approved')->default(true);
            $table->timestamp('sent_at')->useCurrent();
            $table->unsignedBigInteger('parent_message_id')->nullable();
            $table->json('reactions')->nullable();
            $table->integer('confidence_score')->nullable();
            $table->boolean('is_starred')->default(false);
            $table->boolean('is_forwarded')->default(false);
            $table->unsignedBigInteger('forwarded_from')->nullable();
            $table->boolean('is_edited')->default(false);
            $table->string('attachment_url')->nullable();
            $table->string('attachment_type')->nullable();
            $table->string('attachment_name')->nullable();
            $table->integer('attachment_size')->nullable();
            $table->text('transcription')->nullable();
            $table->text('edited_body')->nullable();
            $table->boolean('is_error')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversations');
        Schema::dropIfExists('contacts');
    }
};
