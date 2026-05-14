<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('session_id');
            $table->string('provider');
            $table->string('model');
            $table->foreignId('api_key_id')->nullable()->constrained('ai_api_keys')->onDelete('set null');
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->bigInteger('tokens_in')->default(0);
            $table->bigInteger('tokens_out')->default(0);
            $table->integer('latency_ms')->default(0);
            $table->bigInteger('cost_micro_cents')->nullable();
            $table->boolean('cache_hit')->default(false);
            $table->string('error')->nullable();
            $table->string('error_type')->nullable();
            $table->timestamps();

            $table->index('provider');
            $table->index('model');
            $table->index('session_id');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_audit_logs');
    }
};
