<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('medicine_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('line_number');
            $table->string('medicine_sku');
            $table->string('medicine_name');
            $table->string('medicine_type', 32);
            $table->unsignedInteger('quantity');
            $table->string('unit', 40);
            $table->unsignedBigInteger('unit_price');
            $table->unsignedBigInteger('subtotal');
            $table->timestamps();

            $table->unique(['order_id', 'line_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
