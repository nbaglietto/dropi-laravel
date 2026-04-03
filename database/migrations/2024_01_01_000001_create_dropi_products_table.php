<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dropi_products', function (Blueprint $table) {
            $table->id();
            $table->string('dropi_product_id')->unique();
            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->text('short_description')->nullable();
            $table->string('sku')->unique();
            $table->decimal('price', 10, 2);
            $table->decimal('regular_price', 10, 2)->nullable();
            $table->decimal('cost_price', 10, 2);
            $table->integer('stock_quantity')->default(0);
            $table->string('stock_status')->default('outofstock');
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('supplier_id')->nullable();
            $table->json('images')->nullable();
            $table->json('attributes')->nullable();
            $table->json('variations')->nullable();
            $table->decimal('weight', 8, 2)->default(0);
            $table->json('dimensions')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
            
            $table->index('dropi_product_id');
            $table->index('stock_status');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dropi_products');
    }
};