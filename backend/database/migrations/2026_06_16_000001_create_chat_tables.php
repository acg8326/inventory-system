<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chatbot assistant tables.
 *
 * Stores AI assistant conversations and their messages, scoped per
 * organization (multi-tenant) and owned by a user. Tool calls and results
 * are persisted as messages so the full turn can be replayed and audited.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('org_id')->constrained('orgs')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title')->nullable();
            $table->timestamps();

            $table->index(['org_id', 'user_id']);
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('chat_conversations')->cascadeOnDelete();
            // 'user' | 'assistant' — mirrors the Messages API role.
            $table->string('role', 16);
            // Plain text shown in the UI.
            $table->longText('content')->nullable();
            // Raw content blocks (tool_use / tool_result / text) for faithful replay.
            $table->json('blocks')->nullable();
            // Token accounting from the API response usage object.
            $table->unsignedInteger('input_tokens')->nullable();
            $table->unsignedInteger('output_tokens')->nullable();
            $table->timestamps();

            $table->index('conversation_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_conversations');
    }
};
