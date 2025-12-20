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
        Schema::table('orgs', function (Blueprint $table) {
            $table->string('address', 500)->nullable()->after('plan');
            $table->string('phone', 50)->nullable()->after('address');
            $table->string('email')->nullable()->after('phone');
            $table->string('tin', 50)->nullable()->after('email');
            $table->string('website')->nullable()->after('tin');
            $table->string('logo_path')->nullable()->after('website');
            $table->string('logo_url')->nullable()->after('logo_path');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('orgs', function (Blueprint $table) {
            $table->dropColumn([
                'address',
                'phone',
                'email',
                'tin',
                'website',
                'logo_path',
                'logo_url'
            ]);
        });
    }
};
