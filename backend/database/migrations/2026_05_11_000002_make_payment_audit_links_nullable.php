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
        Schema::table('payment_audit_logs', function (Blueprint $table) {
            // Allow signature/webhook anomalies to be logged even when no payment record is matched yet.
            $table->unsignedBigInteger('payment_id')->nullable()->change();
            $table->unsignedBigInteger('org_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payment_audit_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('payment_id')->nullable(false)->change();
            $table->unsignedBigInteger('org_id')->nullable(false)->change();
        });
    }
};
