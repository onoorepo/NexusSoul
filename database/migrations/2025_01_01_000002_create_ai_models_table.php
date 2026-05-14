<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_models', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->constrained('ai_providers')->onDelete('cascade');
            $table->string('model_id');
            $table->string('display_name');
            $table->integer('max_context_window')->nullable();
            $table->string('modality')->nullable();
            $table->json('pricing')->nullable(); // {"input": float, "output": float} per million tokens
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['provider_id', 'model_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_models');
    }
};
