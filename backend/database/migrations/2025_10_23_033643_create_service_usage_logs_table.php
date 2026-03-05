<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('service_usage_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('org_id')->constrained('orgs')->restrictOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->foreignId('inventory_id')->nullable()->constrained('inventory')->nullOnDelete();
            $table->decimal('quantity_used', 10, 2)->default(0);
            $table->string('used_by')->nullable();
            $table->date('date');
            $table->text('notes')->nullable();
            $table->text('reason')->nullable();
            $table->timestamps();

            $table->index(['org_id', 'date']);
            $table->index(['org_id', 'client_id', 'date']);
            $table->index(['org_id', 'inventory_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('service_usage_log');
    }
};
