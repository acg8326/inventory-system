<?php
// backend/database/migrations/2026_01_31_000000_safe_add_invoice_fields_to_invoices_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * This migration is idempotent: it adds columns only if missing.
     * Prevents "Duplicate column" errors in prod when schema diverges.
     */
    public function up(): void
    {
        if (Schema::hasTable('invoices')) {
            Schema::table('invoices', function (Blueprint $table) {
                // MySQL "after(...)" is optional; order isn’t critical for correctness.
                if (!Schema::hasColumn('invoices', 'invoice_date')) {
                    $table->date('invoice_date')->nullable()->after('has_manual_pricing');
                }

                if (!Schema::hasColumn('invoices', 'due_date')) {
                    $table->date('due_date')->nullable()->after('invoice_date');
                }

                if (!Schema::hasColumn('invoices', 'terms')) {
                    $table->string('terms', 50)
                          ->nullable()
                          ->comment("Payment terms: net_7, net_15, net_30, net_60, due_on_receipt, custom")
                          ->after('due_date');
                }

                if (!Schema::hasColumn('invoices', 'notes')) {
                    $table->text('notes')->nullable()->after('terms');
                }

                // This one already exists in prod for you; guard it to avoid 1060 duplicate error.
                if (!Schema::hasColumn('invoices', 'invoice_number')) {
                    $table->string('invoice_number', 255)->nullable()->after('id');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('invoices')) {
            Schema::table('invoices', function (Blueprint $table) {
                // Drop only if present to keep this reversible in mixed states.
                if (Schema::hasColumn('invoices', 'notes')) {
                    $table->dropColumn('notes');
                }
                if (Schema::hasColumn('invoices', 'terms')) {
                    $table->dropColumn('terms');
                }
                if (Schema::hasColumn('invoices', 'due_date')) {
                    $table->dropColumn('due_date');
                }
                if (Schema::hasColumn('invoices', 'invoice_date')) {
                    $table->dropColumn('invoice_date');
                }
                // Do NOT drop invoice_number if it predates this migration in prod.
                // If you really need to, guard it as well:
                // if (Schema::hasColumn('invoices', 'invoice_number')) { $table->dropColumn('invoice_number'); }
            });
        }
    }
};
