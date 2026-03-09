<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Rename invoice status 'final' → 'unpaid'
     */
    public function up(): void
    {
        // 1. Alter enum to include 'unpaid'
        DB::statement("ALTER TABLE invoices MODIFY COLUMN status ENUM('draft','final','unpaid','paid','overdue') NOT NULL DEFAULT 'draft'");

        // 2. Migrate existing rows
        DB::table('invoices')->where('status', 'final')->update(['status' => 'unpaid']);

        // 3. Remove 'final' from enum
        DB::statement("ALTER TABLE invoices MODIFY COLUMN status ENUM('draft','unpaid','paid','overdue') NOT NULL DEFAULT 'draft'");
    }

    /**
     * Reverse: rename 'unpaid' back to 'final'
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE invoices MODIFY COLUMN status ENUM('draft','final','unpaid','paid','overdue') NOT NULL DEFAULT 'draft'");
        DB::table('invoices')->where('status', 'unpaid')->update(['status' => 'final']);
        DB::statement("ALTER TABLE invoices MODIFY COLUMN status ENUM('draft','final','paid','overdue') NOT NULL DEFAULT 'draft'");
    }
};
