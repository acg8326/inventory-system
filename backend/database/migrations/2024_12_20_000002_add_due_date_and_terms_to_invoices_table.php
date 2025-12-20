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
        Schema::table('invoices', function (Blueprint $table) {
            $table->date('invoice_date')->nullable()->after('has_manual_pricing');
            $table->date('due_date')->nullable()->after('invoice_date');
            $table->string('terms', 50)->nullable()->after('due_date')->comment('Payment terms: net_7, net_15, net_30, net_60, due_on_receipt, custom');
            $table->text('notes')->nullable()->after('terms');
            $table->string('invoice_number')->nullable()->after('id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['invoice_date', 'due_date', 'terms', 'notes', 'invoice_number']);
        });
    }
};
