<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dropi_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('dropi_orders')->onDelete('cascade');
            $table->foreignId('product_id')->nullable()->constrained('dropi_products');
            $table->string('dropi_product_id');
            $table->string('dropi_supplier_id');
            $table->string('name');
            $table->string('sku');
            $table->integer('quantity');
            $table->decimal('price', 10, 2);
            $table->decimal('total', 10, 2);
            $table->json('variation_data')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dropi_order_items');
    }
};