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
        Schema::table('service_usage_log', function (Blueprint $table) {
            // Add inventory tracking to usage logs
            $table->foreignId('inventory_id')->nullable()->after('client_id')->constrained('inventory')->nullOnDelete();
            $table->decimal('quantity_used', 10, 2)->default(0)->after('inventory_id');
            $table->string('used_by')->nullable()->after('quantity_used');
            $table->text('reason')->nullable()->after('notes');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('service_usage_log', function (Blueprint $table) {
            $table->dropForeign(['inventory_id']);
            $table->dropColumn([
                'inventory_id',
                'quantity_used',
                'used_by', 
                'reason'
            ]);
        });
    }
};