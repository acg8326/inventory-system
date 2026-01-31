<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Use raw SQL to modify column without doctrine/dbal
        DB::statement('ALTER TABLE inventory_movements MODIFY reference_id BIGINT UNSIGNED NULL');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Revert to non-nullable (will fail if nulls exist)
        DB::statement('ALTER TABLE inventory_movements MODIFY reference_id BIGINT UNSIGNED NOT NULL');
    }
};
