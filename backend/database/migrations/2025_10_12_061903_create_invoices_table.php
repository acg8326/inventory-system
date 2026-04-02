<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('org_id')->constrained('orgs')->restrictOnDelete();
            $table->foreignId('client_id')->constrained('clients')->restrictOnDelete();
            $table->string('invoice_number')->nullable();
            $table->enum('status', ['draft', 'unpaid', 'paid', 'overdue'])->default('draft');
            $table->date('paid_at')->nullable();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount_total', 12, 2)->default(0);
            $table->decimal('tax_total', 12, 2)->default(0);
            $table->decimal('grand_total', 12, 2)->default(0);
            $table->boolean('has_manual_pricing')->default(false);
            $table->date('invoice_date')->nullable();
            $table->date('due_date')->nullable();
            $table->string('terms', 50)->nullable()->comment('Payment terms: net_7, net_15, net_30, net_60, due_on_receipt, custom');
            $table->text('notes')->nullable();
            $table->json('tagged_user_ids')->nullable();
            $table->unsignedBigInteger('assigned_by')->nullable();
            $table->text('internal_note')->nullable();
            $table->timestamps();

            $table->foreign('assigned_by')->references('id')->on('users')->nullOnDelete();

            $table->index(['org_id', 'client_id', 'status']);
            $table->index(['org_id', 'status', 'created_at']);
            $table->index(['org_id', 'invoice_number']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('invoices');
    }
};
