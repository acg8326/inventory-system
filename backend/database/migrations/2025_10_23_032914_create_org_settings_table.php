<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('org_settings', function (Blueprint $table) {
            $table->foreignId('org_id')->primary()->constrained('orgs')->cascadeOnDelete();
            $table->enum('business_type', ['service','product','mixed'])->default('mixed');
            $table->boolean('invoices_enabled')->default(true);
            $table->boolean('customer_reports_enabled')->default(true);
            $table->boolean('invoice_customization_enabled')->default(true);
            $table->enum('default_pricing_mode', ['fixed','flex'])->default('flex');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('org_settings');
    }
};
