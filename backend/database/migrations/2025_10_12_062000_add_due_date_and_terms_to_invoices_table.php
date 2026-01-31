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
        // Check columns before the Schema::table closure
        $hasInvoiceDate = Schema::hasColumn('invoices', 'invoice_date');
        $hasDueDate = Schema::hasColumn('invoices', 'due_date');
        $hasTerms = Schema::hasColumn('invoices', 'terms');
        $hasNotes = Schema::hasColumn('invoices', 'notes');
        $hasInvoiceNumber = Schema::hasColumn('invoices', 'invoice_number');

        Schema::table('invoices', function (Blueprint $table) use ($hasInvoiceDate, $hasDueDate, $hasTerms, $hasNotes, $hasInvoiceNumber) {
            if (!$hasInvoiceDate) {
                $table->date('invoice_date')->nullable();
            }
            if (!$hasDueDate) {
                $table->date('due_date')->nullable();
            }
            if (!$hasTerms) {
                $table->string('terms', 50)->nullable()->comment('Payment terms: net_7, net_15, net_30, net_60, due_on_receipt, custom');
            }
            if (!$hasNotes) {
                $table->text('notes')->nullable();
            }
            if (!$hasInvoiceNumber) {
                $table->string('invoice_number')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        $columns = [];
        if (Schema::hasColumn('invoices', 'invoice_date')) $columns[] = 'invoice_date';
        if (Schema::hasColumn('invoices', 'due_date')) $columns[] = 'due_date';
        if (Schema::hasColumn('invoices', 'terms')) $columns[] = 'terms';
        if (Schema::hasColumn('invoices', 'notes')) $columns[] = 'notes';
        if (Schema::hasColumn('invoices', 'invoice_number')) $columns[] = 'invoice_number';

        if (!empty($columns)) {
            Schema::table('invoices', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
