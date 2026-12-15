<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('verified_at')->nullable()->after('status');
            $table->timestamp('payment_confirmed_at')->nullable()->after('verified_at');
            $table->timestamp('preparing_at')->nullable()->after('payment_confirmed_at');
            $table->timestamp('ready_at')->nullable()->after('preparing_at');
            $table->timestamp('completed_at')->nullable()->after('ready_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'verified_at',
                'payment_confirmed_at',
                'preparing_at',
                'ready_at',
                'completed_at',
            ]);
        });
    }
};
