<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('org_settings', function (Blueprint $table) {
            $table->foreignId('org_id')->primary()->constrained('orgs')->cascadeOnDelete();
            $table->enum('business_type', ['service', 'product', 'mixed'])->default('mixed');

            // Core feature toggles
            $table->boolean('invoices_enabled')->default(true);
            $table->boolean('customer_reports_enabled')->default(true);
            $table->boolean('invoice_customization_enabled')->default(true);

            // Plan-gated: invoice templates (Growth+)
            $table->boolean('editable_invoice_templates')->default(false);
            $table->string('active_invoice_template')->default('default');

            // Plan-gated: bulk import / CSV export (Growth+)
            $table->boolean('bulk_import_enabled')->default(false);
            $table->boolean('csv_export_enabled')->default(false);

            // Alert features
            $table->boolean('low_stock_alerts_enabled')->default(true);
            $table->unsignedInteger('default_low_stock_threshold')->default(10)
                ->comment('Global fallback reorder level when a product has no reorder_level set');
            $table->boolean('invoice_status_alerts_enabled')->default(true);
            $table->boolean('due_date_reminders_enabled')->default(false);

            // Plan-gated: enhanced reports (Growth+)
            $table->boolean('enhanced_reports_enabled')->default(false);

            // Pricing & tax
            $table->enum('default_pricing_mode', ['fixed', 'flex'])->default('flex');
            $table->decimal('default_tax_rate', 5, 2)->default(12.00);

            // Inventory settings
            $table->enum('inventory_mode', ['invoice', 'usage'])->default('invoice');
            $table->boolean('allow_stock_restoration')->default(true);
            $table->boolean('require_void_approval')->default(false);
            $table->integer('void_time_limit_hours')->default(24);
            $table->enum('stock_deduction_timing', ['final', 'sent', 'paid'])->default('final');

            // Invoice template selection
            $table->string('invoice_template', 50)->default('classic');

            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('org_settings');
    }
};
