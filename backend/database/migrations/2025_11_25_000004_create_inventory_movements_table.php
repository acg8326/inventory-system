<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('org_id')->constrained('orgs')->restrictOnDelete();
            $table->foreignId('inventory_id')->constrained('inventory')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();

            // Reference to what caused this movement
            $table->string('reference_type', 50);
            $table->unsignedBigInteger('reference_id')->nullable();

            // Stock quantities
            $table->integer('quantity_before');
            $table->integer('quantity_changed');
            $table->integer('quantity_after');

            // Context and audit information
            $table->string('reason', 500);
            $table->json('metadata')->nullable();

            $table->timestamps();

            $table->index(['org_id', 'inventory_id', 'created_at']);
            $table->index(['reference_type', 'reference_id']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('inventory_movements');
    }
};
