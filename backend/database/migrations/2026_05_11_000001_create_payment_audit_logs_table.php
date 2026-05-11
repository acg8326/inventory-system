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
        Schema::create('payment_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
            $table->foreignId('org_id')->constrained('orgs')->cascadeOnDelete();
            
            // Event tracking
            $table->enum('event_type', [
                'checkout_created',         // Checkout session initiated
                'webhook_received',         // Webhook received from HitPay
                'signature_verified',       // Webhook signature validated
                'webhook_processed',        // Webhook fully processed
                'payment_activated',        // Subscription activated after payment
                'email_sent',               // Confirmation emails sent
                'verification_checked',     // Client-side verify endpoint called
                'payment_expired',          // Payment/checkout expired
                'payment_failed',           // Payment failed
                'manual_investigation',     // Support/admin investigation note
            ])->index();
            
            // Who triggered this
            $table->enum('actor', ['system', 'hitpay_webhook', 'user_verify', 'admin'])->default('system');
            $table->unsignedBigInteger('user_id')->nullable();
            
            // HTTP context
            $table->string('http_method', 10)->nullable();        // GET, POST, etc.
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->string('client_ip', 45)->nullable();          // IPv4 or IPv6
            
            // Request/Response data
            $table->longText('request_payload')->nullable();      // Full webhook/API request
            $table->longText('response_payload')->nullable();     // What we responded
            $table->longText('hitpay_response')->nullable();      // HitPay API response if called
            
            // HitPay context
            $table->string('hitpay_payment_id', 255)->nullable();  // HitPay payment request ID
            $table->string('hitpay_request_id', 255)->nullable();  // HitPay x-request-id header
            $table->unsignedSmallInteger('hitpay_retry_count')->default(0);  // HitPay webhook attempt #
            $table->datetime('hitpay_timestamp')->nullable();      // Timestamp from HitPay
            $table->datetime('our_timestamp')->nullable();         // Our server timestamp (for clock skew detection)
            $table->bigInteger('clock_skew_ms')->nullable();       // Difference in milliseconds
            
            // Amount validation
            $table->decimal('amount_expected', 10, 2)->nullable();
            $table->decimal('amount_received', 10, 2)->nullable();
            $table->boolean('amount_mismatch')->default(false);
            
            // Payment method tracking
            $table->string('payment_method_requested', 50)->nullable();  // What frontend/config asked for
            $table->string('payment_method_received', 50)->nullable();   // What HitPay reported
            
            // Webhook integrity
            $table->boolean('signature_valid')->nullable();
            $table->string('signature_provided', 255)->nullable();
            $table->string('signature_computed', 255)->nullable();
            $table->boolean('is_duplicate')->default(false);       // Did we skip this as duplicate?
            $table->unsignedInteger('deduplication_latency_ms')->nullable();  // Time since first occurrence
            
            // Performance
            $table->unsignedInteger('latency_ms')->nullable();     // How long this event took to process
            
            // Errors & investigation
            $table->string('error_code', 50)->nullable();          // Our error classification
            $table->text('error_message')->nullable();
            $table->text('stack_trace')->nullable();               // Exception stack trace if applicable
            $table->text('notes')->nullable();                     // Support notes, investigation findings
            
            // Timestamps
            $table->timestamps();
            
            // Indexes for investigation queries
            $table->index(['payment_id', 'event_type']);
            $table->index(['org_id', 'created_at']);
            $table->index(['event_type', 'created_at']);
            $table->index('hitpay_payment_id');
            $table->index('hitpay_request_id');
            $table->index('signature_valid');
            $table->index('amount_mismatch');
            $table->index('is_duplicate');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_audit_logs');
    }
};
