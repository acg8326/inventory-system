<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {

    Schema::create('orgs', function (Blueprint $table) {
      $table->id();
      $table->string('name');
      $table->string('plan')->default('basic'); // basic|growth|business
      $table->timestamps();
    });

    Schema::create('users', function (Blueprint $table) {
      $table->id();
      $table->foreignId('org_id')->constrained('orgs')->restrictOnDelete();
      $table->string('name');
      $table->string('email')->unique();
      $table->string('password');
      $table->enum('role',['admin','staff'])->default('staff');
      $table->rememberToken();
      $table->timestamps();
      $table->index(['org_id','role']);
    });

    Schema::create('org_settings', function (Blueprint $table) {
      $table->foreignId('org_id')->primary()->constrained('orgs')->cascadeOnDelete();
      $table->enum('business_type', ['service','product','mixed'])->default('mixed');
      $table->boolean('invoices_enabled')->default(true);
      $table->boolean('customer_reports_enabled')->default(true);
      $table->boolean('invoice_customization_enabled')->default(true);
      $table->enum('default_pricing_mode', ['fixed','flex'])->default('flex');
      $table->timestamps();
    });

    Schema::create('inventory', function (Blueprint $table) {
      $table->id();
      $table->foreignId('org_id')->constrained('orgs')->restrictOnDelete();
      $table->string('sku')->nullable();
      $table->string('name');
      $table->string('category')->nullable();
      $table->string('unit')->nullable();
      $table->decimal('catalog_price',12,2)->default(0);
      $table->integer('qty_on_hand')->default(0);
      $table->integer('reorder_level')->default(0);
      $table->timestamps();
      $table->index(['org_id','name']);
    });

    Schema::create('clients', function (Blueprint $table) {
      $table->id();
      $table->foreignId('org_id')->constrained('orgs')->restrictOnDelete();
      $table->string('name');
      $table->string('email')->nullable();
      $table->string('phone')->nullable();
      $table->text('notes')->nullable();
      $table->timestamps();
      $table->index(['org_id','name']);
    });

    Schema::create('invoices', function (Blueprint $table) {
      $table->id();
      $table->foreignId('org_id')->constrained('orgs')->restrictOnDelete();
      $table->foreignId('client_id')->constrained('clients')->restrictOnDelete();
      $table->enum('status',['draft','final','paid','overdue'])->default('draft');
      $table->decimal('subtotal',12,2)->default(0);
      $table->decimal('discount_total',12,2)->default(0);
      $table->decimal('tax_total',12,2)->default(0);
      $table->decimal('grand_total',12,2)->default(0);
      $table->boolean('has_manual_pricing')->default(false);
      $table->timestamps();
      $table->index(['org_id','client_id','status']);
    });

    Schema::create('invoice_lines', function (Blueprint $table) {
      $table->id();
      $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
      $table->foreignId('product_id')->constrained('inventory')->restrictOnDelete();
      $table->integer('qty')->default(1);
      $table->decimal('catalog_price',12,2);
      $table->decimal('final_price',12,2);
      $table->enum('line_discount_type',['amount','percent'])->default('amount');
      $table->decimal('line_discount_value',12,2)->default(0);
      $table->decimal('tax_rate',5,2)->default(0);
      $table->timestamps();
    });

    Schema::create('invoice_audit', function (Blueprint $table) {
      $table->id();
      $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
      $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
      $table->string('field_changed');
      $table->text('old_value')->nullable();
      $table->text('new_value')->nullable();
      $table->timestamps();
      $table->index(['invoice_id','created_at']);
    });

    Schema::create('service_usage_log', function (Blueprint $table) {
      $table->id();
      $table->foreignId('org_id')->constrained('orgs')->restrictOnDelete();
      $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
      $table->date('date');
      $table->text('notes')->nullable();
      $table->timestamps();
    });
  }

  public function down(): void {
    Schema::dropIfExists('service_usage_log');
    Schema::dropIfExists('invoice_audit');
    Schema::dropIfExists('invoice_lines');
    Schema::dropIfExists('invoices');
    Schema::dropIfExists('clients');
    Schema::dropIfExists('inventory');
    Schema::dropIfExists('org_settings');
    Schema::dropIfExists('users');
    Schema::dropIfExists('orgs');
  }
};
