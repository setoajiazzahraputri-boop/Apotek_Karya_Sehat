<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code')->unique();
            $table->string('recipient_name');
            $table->string('recipient_phone', 32)->nullable();
            $table->string('status', 40)->default('pending')->index();
            $table->string('prescription_status', 40)->default('not_required')->index();
            $table->string('payment_status', 40)->default('unpaid')->index();
            $table->string('pickup_status', 40)->default('not_ready')->index();
            $table->unsignedBigInteger('total_amount')->default(0);
            $table->text('notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('placed_at')->nullable()->index();
            $table->timestamp('payment_verified_at')->nullable();
            $table->timestamp('ready_for_pickup_at')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->string('picked_up_by', 120)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
