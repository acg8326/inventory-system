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
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('org_id')->after('id')->constrained('orgs')->restrictOnDelete();
            $table->enum('role', ['admin', 'staff'])->after('password')->default('staff');
            $table->index(['org_id', 'role']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['org_id', 'role']);
            $table->dropForeign(['org_id']);
            $table->dropColumn(['org_id', 'role']);
        });
    }
};
