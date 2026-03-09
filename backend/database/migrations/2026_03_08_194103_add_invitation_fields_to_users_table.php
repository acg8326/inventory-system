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
        Schema::table('users', function (Blueprint $table) {
            $table->string('invitation_token', 64)->nullable()->after('role');
            $table->timestamp('invitation_sent_at')->nullable()->after('invitation_token');
            $table->timestamp('invitation_accepted_at')->nullable()->after('invitation_sent_at');
            $table->unsignedBigInteger('invited_by')->nullable()->after('invitation_accepted_at');
            $table->enum('status', ['active', 'pending'])->default('active')->after('invited_by');

            $table->index('invitation_token');
            $table->foreign('invited_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['invited_by']);
            $table->dropIndex(['invitation_token']);
            $table->dropColumn(['invitation_token', 'invitation_sent_at', 'invitation_accepted_at', 'invited_by', 'status']);
        });
    }
};
