<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Creates the invoice_templates table for storing organization-specific
     * template customizations for the Growth tier.
     */
    public function up(): void
    {
        // Only create table if it doesn't exist
        if (!Schema::hasTable('invoice_templates')) {
            Schema::create('invoice_templates', function (Blueprint $table) {
                $table->id();
                $table->foreignId('org_id')->constrained('orgs')->onDelete('cascade');
                $table->string('template_id', 50); // 'classic', 'modern', etc.
                $table->json('config'); // Template customization settings
                $table->timestamps();
                
                // Unique constraint: one customization per template per org
                $table->unique(['org_id', 'template_id']);
            });
        }

        // Add invoice_template column to org_settings if not exists
        if (!Schema::hasColumn('org_settings', 'invoice_template')) {
            Schema::table('org_settings', function (Blueprint $table) {
                $table->string('invoice_template', 50)->default('classic')->after('default_pricing_mode');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_templates');
        
        if (Schema::hasColumn('org_settings', 'invoice_template')) {
            Schema::table('org_settings', function (Blueprint $table) {
                $table->dropColumn('invoice_template');
            });
        }
    }
};
