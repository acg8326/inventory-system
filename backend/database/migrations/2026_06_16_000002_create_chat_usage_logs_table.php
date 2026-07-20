<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * AI assistant token-usage log.
 *
 * One row per assistant turn, for per-org cost/usage reporting and abuse
 * monitoring. Kept independent of chat_messages so usage survives conversation
 * deletion (conversation_id is nullable, no cascade).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_usage_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('org_id')->constrained('orgs')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('conversation_id')->nullable();
            $table->string('model');
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->timestamps();

            $table->index(['org_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_usage_logs');
    }
};
