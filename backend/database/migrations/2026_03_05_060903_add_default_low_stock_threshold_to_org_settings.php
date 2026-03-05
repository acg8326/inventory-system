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
        Schema::table('org_settings', function (Blueprint $table) {
            $table->unsignedInteger('default_low_stock_threshold')
                ->default(10)
                ->after('low_stock_alerts_enabled')
                ->comment('Global fallback reorder level when a product has no reorder_level set');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('org_settings', function (Blueprint $table) {
            $table->dropColumn('default_low_stock_threshold');
        });
    }
};
