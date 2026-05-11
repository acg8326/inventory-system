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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('org_id')->constrained('orgs')->cascadeOnDelete();
            
            // Subscription invoice
            $table->string('invoice_number')->nullable();          // e.g. GSV-2026-0001

            // Plan & billing details
            $table->string('plan', 50);                           // basic, growth
            $table->decimal('subtotal', 10, 2)->default(0);       // Base price before VAT
            $table->decimal('vat_rate', 5, 2)->default(12.00);    // VAT percentage (12%)
            $table->decimal('vat_amount', 10, 2)->default(0);     // Computed VAT amount
            $table->decimal('amount', 10, 2);                     // Total amount incl. VAT
            $table->string('currency', 3)->default('PHP');
            $table->unsignedTinyInteger('months')->default(1);    // Number of months paid
            
            // Payment status
            $table->enum('status', [
                'pending',       // Checkout created, awaiting payment
                'paid',          // Payment successful
                'failed',        // Payment failed
                'expired',       // Checkout session expired
                'refunded',      // Payment refunded
            ])->default('pending');
            
            // Payment type
            $table->enum('type', [
                'new',           // New subscription
                'renewal',       // Subscription renewal
                'upgrade',       // Plan upgrade
            ])->default('new');
            
            // Payment provider details
            $table->string('provider', 50)->default('hitpay');
            $table->string('checkout_session_id')->nullable();    // Provider checkout/invoice ID
            $table->string('payment_id')->nullable();             // Provider payment transaction ID
            $table->string('payment_method')->nullable();         // card, gcash, paynow_online, etc.
            
            // Upgrade proration
            $table->decimal('upgrade_credit', 10, 2)->default(0); // Credit from current plan on upgrade

            // Subscription period this payment covers
            $table->date('period_start')->nullable();             // Subscription period start
            $table->date('period_end')->nullable();               // Subscription period end
            
            // Timestamps
            $table->timestamp('paid_at')->nullable();             // When payment was confirmed
            $table->timestamps();
            
            // Indexes
            $table->index('org_id');
            $table->index('status');
            $table->index('checkout_session_id');
            $table->index('payment_id');
            $table->index(['org_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
