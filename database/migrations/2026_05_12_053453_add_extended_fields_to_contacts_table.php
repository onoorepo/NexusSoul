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
        Schema::table('contacts', function (Blueprint $table) {
            $table->string('email')->nullable()->after('name');
            $table->string('secondary_phone')->nullable()->after('phone_number');
            $table->string('whatsapp_id')->nullable()->after('secondary_phone');
            $table->json('social_handles')->nullable()->after('metadata');
            $table->json('preferences')->nullable()->after('social_handles');
            $table->json('character_traits')->nullable()->after('preferences');
            $table->json('events')->nullable()->after('character_traits');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->dropColumn([
                'email',
                'secondary_phone',
                'whatsapp_id',
                'social_handles',
                'preferences',
                'character_traits',
                'events'
            ]);
        });
    }
};
