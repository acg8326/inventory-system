<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('orgs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('plan')->default('basic');

            // Subscription management
            $table->enum('subscription_status', ['trial', 'active', 'pending', 'past_due', 'cancelled', 'expired'])
                ->default('trial');
            $table->date('trial_ends_at')->nullable();
            $table->timestamp('trial_used_at')->nullable();
            $table->date('paid_until')->nullable();
            $table->string('payment_customer_id')->nullable();

            // Organization details
            $table->string('address', 500)->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('email')->nullable();
            $table->string('tin', 50)->nullable();
            $table->string('website')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('logo_url')->nullable();

            $table->timestamps();

            $table->index(['subscription_status', 'trial_ends_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('orgs');
    }
};
