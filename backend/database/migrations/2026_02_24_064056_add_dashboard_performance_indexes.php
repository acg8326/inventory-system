<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add composite indexes that the dashboard summary endpoint needs.
     *
     * inventory  → (org_id, qty_on_hand)  covers OOS/low-stock counts + attention list
     * invoices   → (org_id, status, due_date) covers overdue count + overdue/unpaid-final lists
     * invoices   → (org_id, status, paid_at)  covers monthly revenue SUM + top-client GROUP BY
     */
    public function up(): void
    {
        Schema::table('inventory', function (Blueprint $table) {
            $table->index(['org_id', 'qty_on_hand'], 'inventory_org_qty_index');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->index(['org_id', 'status', 'due_date'], 'invoices_org_status_due_index');
            $table->index(['org_id', 'status', 'paid_at'], 'invoices_org_status_paid_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inventory', function (Blueprint $table) {
            $table->dropIndex('inventory_org_qty_index');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropIndex('invoices_org_status_due_index');
            $table->dropIndex('invoices_org_status_paid_index');
        });
    }
};
