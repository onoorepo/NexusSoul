<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            // Reply/Quote reference
            $table->foreignId('parent_message_id')->nullable()->after('id')
                ->constrained('messages')->onDelete('set null');
            
            // Reaction counts stored as JSON: {"👍": 3, "❤️": 1}
            $table->json('reactions')->nullable()->after('sent_at');
            
            // AI confidence score (0-100 percentage)
            $table->unsignedTinyInteger('confidence_score')->nullable()->after('reasoning');
            
            // Flag for AI error messages (error not sent to WhatsApp)
            $table->boolean('is_error')->default(false)->after('is_approved');
        });
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropForeign(['parent_message_id']);
            $table->dropColumn(['parent_message_id', 'reactions', 'confidence_score', 'is_error']);
        });
    }
};
