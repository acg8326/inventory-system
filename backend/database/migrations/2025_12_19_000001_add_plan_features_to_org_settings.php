<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Adds plan-gated feature columns to org_settings table.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('org_settings', function (Blueprint $table) {
            // Invoice template features (Growth+)
            $table->boolean('editable_invoice_templates')->default(false)->after('invoice_customization_enabled');
            $table->string('active_invoice_template')->default('default')->after('editable_invoice_templates');
            
            // Bulk import features (Growth+)
            $table->boolean('bulk_import_enabled')->default(false)->after('active_invoice_template');
            
            // CSV export features (Growth+)
            $table->boolean('csv_export_enabled')->default(false)->after('bulk_import_enabled');
            
            // Email alert features
            $table->boolean('low_stock_alerts_enabled')->default(true)->after('csv_export_enabled');
            $table->boolean('invoice_status_alerts_enabled')->default(true)->after('low_stock_alerts_enabled');
            $table->boolean('due_date_reminders_enabled')->default(false)->after('invoice_status_alerts_enabled'); // Growth+
            
            // Report features
            $table->boolean('enhanced_reports_enabled')->default(false)->after('due_date_reminders_enabled'); // Growth+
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
                'editable_invoice_templates',
                'active_invoice_template',
                'bulk_import_enabled',
                'csv_export_enabled',
                'low_stock_alerts_enabled',
                'invoice_status_alerts_enabled',
                'due_date_reminders_enabled',
                'enhanced_reports_enabled',
            ]);
        });
    }
};
