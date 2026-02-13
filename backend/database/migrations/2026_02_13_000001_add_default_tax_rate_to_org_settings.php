<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Adds default_tax_rate column to org_settings table.
     * Default is 12% based on Philippine VAT standard.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('org_settings', function (Blueprint $table) {
            // Default tax rate for invoices (Philippine VAT = 12%)
            $table->decimal('default_tax_rate', 5, 2)->default(12.00)->after('default_pricing_mode');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('org_settings', function (Blueprint $table) {
            $table->dropColumn('default_tax_rate');
        });
    }
};
