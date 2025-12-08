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
        Schema::table('org_settings', function (Blueprint $table) {
            // Inventory mode configuration
            $table->enum('inventory_mode', ['invoice', 'usage'])->default('invoice')->after('default_pricing_mode');
            
            // Stock rollback configuration
            $table->boolean('allow_stock_restoration')->default(true)->after('inventory_mode');
            $table->boolean('require_void_approval')->default(false)->after('allow_stock_restoration');
            $table->integer('void_time_limit_hours')->default(24)->after('require_void_approval');
            $table->enum('stock_deduction_timing', ['final', 'sent', 'paid'])->default('final')->after('void_time_limit_hours');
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
            $table->dropColumn([
                'inventory_mode',
                'allow_stock_restoration', 
                'require_void_approval',
                'void_time_limit_hours',
                'stock_deduction_timing'
            ]);
        });
    }
};