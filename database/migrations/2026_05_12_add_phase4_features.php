<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Message attachments and star/forward/edit
        Schema::table('messages', function (Blueprint $table) {
            $table->boolean('is_starred')->default(false)->after('is_error');
            $table->boolean('is_forwarded')->default(false)->after('is_starred');
            $table->unsignedBigInteger('forwarded_from')->nullable()->after('is_forwarded');
            $table->boolean('is_edited')->default(false)->after('forwarded_from');
            $table->string('attachment_url')->nullable()->after('body');
            $table->string('attachment_type')->nullable()->after('attachment_url');
            $table->string('attachment_name')->nullable()->after('attachment_type');
            $table->unsignedInteger('attachment_size')->nullable()->after('attachment_name');
            $table->text('transcription')->nullable()->after('attachment_size');
            $table->text('edited_body')->nullable()->after('transcription');
            $table->index(['is_starred']);
            $table->index(['is_forwarded']);
        });

        // Conversations: pin, unread tracking
        Schema::table('conversations', function (Blueprint $table) {
            $table->boolean('is_pinned')->default(false)->after('last_message_at');
            $table->unsignedInteger('unread_count')->default(0)->after('is_pinned');
            $table->index(['is_pinned']);
        });

        // Contacts: block, mute
        Schema::table('contacts', function (Blueprint $table) {
            $table->boolean('is_blocked')->default(false)->after('events');
            $table->boolean('notifications_muted')->default(false)->after('is_blocked');
        });

        // Message activities (typing indicators, presence)
        Schema::create('message_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->enum('activity_type', ['typing', 'online', 'offline', 'reading']);
            $table->timestamps();

            $table->index(['conversation_id', 'user_id']);
        });

        // Read receipts
        Schema::create('read_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->timestamp('read_at')->useCurrent();

            $table->unique(['message_id', 'user_id']);
        });

        // Full-text index for search (MySQL)
        Schema::table('messages', function (Blueprint $table) {
            $table->fullText('body');
        });
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropFullText('body');
            $table->dropColumn(['is_starred', 'is_forwarded', 'forwarded_from', 'is_edited',
                'attachment_url', 'attachment_type', 'attachment_name', 'attachment_size',
                'transcription', 'edited_body']);
        });

        Schema::table('conversations', function (Blueprint $table) {
            $table->dropColumn(['is_pinned', 'unread_count']);
        });

        Schema::table('contacts', function (Blueprint $table) {
            $table->dropColumn(['is_blocked', 'notifications_muted']);
        });

        Schema::dropIfExists('message_activities');
        Schema::dropIfExists('read_receipts');
    }
};