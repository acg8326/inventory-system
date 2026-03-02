<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Adds subscription management fields to organizations table.
     * Existing accounts are grandfathered as 'active' subscribers.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('orgs', function (Blueprint $table) {
            // Subscription status: trial, active, pending, past_due, cancelled, expired
            $table->enum('subscription_status', ['trial', 'active', 'pending', 'past_due', 'cancelled', 'expired'])
                ->default('trial')
                ->after('plan');
            
            // Trial end date (14 days from signup for new users)
            $table->date('trial_ends_at')
                ->nullable()
                ->after('subscription_status');
            
            // Subscription paid through this date
            $table->date('paid_until')
                ->nullable()
                ->after('trial_ends_at');
            
            // Payment provider customer ID (for future integration)
            $table->string('payment_customer_id')
                ->nullable()
                ->after('paid_until');
            
            // Index for efficient queries
            $table->index(['subscription_status', 'trial_ends_at']);
        });
        
        // Grandfather existing accounts as 'active' (Option A)
        DB::table('orgs')->update([
            'subscription_status' => 'active',
            'trial_ends_at' => null,
            'paid_until' => null,
        ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('orgs', function (Blueprint $table) {
            $table->dropIndex(['subscription_status', 'trial_ends_at']);
            $table->dropColumn([
                'subscription_status',
                'trial_ends_at', 
                'paid_until',
                'payment_customer_id'
            ]);
        });
    }
};
