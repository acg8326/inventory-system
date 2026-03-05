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
        Schema::create('trial_funnel_emails', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('org_id');
            $table->string('email_key', 50);
            $table->timestamp('sent_at');

            $table->foreign('org_id')->references('id')->on('orgs')->onDelete('cascade');
            $table->unique(['org_id', 'email_key']);
            $table->index('org_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trial_funnel_emails');
    }
};
