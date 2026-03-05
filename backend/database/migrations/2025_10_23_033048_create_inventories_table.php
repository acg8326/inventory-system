<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('inventory', function (Blueprint $table) {
            $table->id();
            $table->foreignId('org_id')->constrained('orgs')->restrictOnDelete();
            $table->string('sku')->nullable();
            $table->string('name');
            $table->string('category')->nullable();
            $table->string('unit')->nullable();
            $table->decimal('catalog_price', 12, 2)->default(0);
            $table->integer('qty_on_hand')->default(0);
            $table->integer('reorder_level')->default(0);
            $table->integer('version')->default(1);
            $table->integer('low_stock_threshold')->default(5);
            $table->timestamps();

            $table->index(['org_id', 'name']);
            $table->index(['org_id', 'sku']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('inventory');
    }
};
