<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('tenant_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('sku');
            $table->decimal('price', 10, 2);
            $table->integer('stock_qty')->default(0);
            $table->integer('low_stock_threshold')->default(10);
            $table->timestamps();

            $table->unique(['tenant_id', 'sku']);
            $table->index('tenant_id');
            $table->index(['tenant_id', 'stock_qty']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
