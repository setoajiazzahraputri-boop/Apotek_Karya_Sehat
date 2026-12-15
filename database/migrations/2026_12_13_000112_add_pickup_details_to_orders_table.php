<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('pickup_deadline')->nullable();
            $table->timestamp('pickup_window_start')->nullable();
            $table->timestamp('pickup_window_end')->nullable();
            $table->string('pickup_counter', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'pickup_deadline',
                'pickup_window_start',
                'pickup_window_end',
                'pickup_counter',
            ]);
        });
    }
};
