<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $customer = User::where('email', 'test@example.com')->first();

        if (! $customer) {
            return;
        }

        $createdAt = now()->subHours(2);
        $order = Order::updateOrCreate(
            ['reference' => '#AKS-2410'],
            [
                'user_id' => $customer->id,
                'title' => 'Amoxicillin',
                'details' => '2 strip · Ambil di apotek',
                'status' => 'Sedang disiapkan apoteker',
                'payment_method' => 'qris',
                'payment_status' => 'paid',
                'total' => 35000,
                'verified_at' => $createdAt->copy()->addMinutes(7),
                'payment_confirmed_at' => $createdAt->copy()->addMinutes(14),
                'preparing_at' => $createdAt->copy()->addMinutes(20),
                'pickup_deadline' => null,
                'pickup_window_start' => null,
                'pickup_window_end' => null,
                'pickup_counter' => null,
            ]
        );

        $readyOrder = Order::updateOrCreate(
            ['reference' => '#AKS-2411'],
            [
                'user_id' => $customer->id,
                'title' => 'Amoxicillin',
                'details' => '2 strip · Ambil di apotek',
                'status' => 'ready_for_pickup',
                'payment_method' => 'qris',
                'payment_status' => 'paid',
                'total' => 35000,
                'verified_at' => $createdAt->copy()->addMinutes(7),
                'payment_confirmed_at' => $createdAt->copy()->addMinutes(14),
                'preparing_at' => $createdAt->copy()->addMinutes(36),
                'ready_at' => $createdAt->copy()->addMinutes(42),
                'pickup_deadline' => now('Asia/Jakarta')->setTime(21, 0)->utc(),
                'pickup_window_start' => now('Asia/Jakarta')->setTime(16, 0)->utc(),
                'pickup_window_end' => now('Asia/Jakarta')->setTime(18, 0)->utc(),
                'pickup_counter' => 'Kasir Resep',
            ]
        );

        $readyOrder->forceFill(['created_at' => $createdAt])->save();

        OrderItem::updateOrCreate(
            ['order_id' => $readyOrder->id, 'name' => 'Amoxicillin'],
            [
                'dosage' => '500 mg',
                'unit' => 'Strip',
                'quantity' => 2,
                'subtotal' => 33000,
            ]
        );

        $cashierOrder = Order::updateOrCreate(
            ['reference' => '#AKS-2414'],
            [
                'user_id' => $customer->id,
                'title' => 'Amoxicillin',
                'details' => '2 strip · Ambil di apotek',
                'status' => 'ready_for_pickup',
                'payment_method' => 'bayar_di_kasir',
                'payment_status' => 'unpaid',
                'total' => 35000,
                'verified_at' => $createdAt->copy()->addMinutes(7),
                'payment_confirmed_at' => $createdAt->copy()->addMinutes(14),
                'preparing_at' => $createdAt->copy()->addMinutes(36),
                'ready_at' => $createdAt->copy()->addMinutes(42),
                'pickup_deadline' => now('Asia/Jakarta')->setTime(21, 0)->utc(),
                'pickup_window_start' => now('Asia/Jakarta')->setTime(16, 0)->utc(),
                'pickup_window_end' => now('Asia/Jakarta')->setTime(18, 0)->utc(),
                'pickup_counter' => 'Kasir Resep',
            ]
        );

        $cashierOrder->forceFill(['created_at' => $createdAt])->save();

        OrderItem::updateOrCreate(
            ['order_id' => $cashierOrder->id, 'name' => 'Amoxicillin'],
            [
                'dosage' => '500 mg',
                'unit' => 'Strip',
                'quantity' => 2,
                'subtotal' => 33000,
            ]
        );

        $completedOrder = Order::updateOrCreate(
            ['reference' => '#AKS-2415'],
            [
                'user_id' => $customer->id,
                'title' => 'Amoxicillin',
                'details' => '2 strip · Ambil di apotek',
                'status' => 'completed',
                'payment_method' => 'qris',
                'payment_status' => 'paid',
                'total' => 35000,
                'verified_at' => $createdAt->copy()->addMinutes(21),
                'payment_confirmed_at' => $createdAt->copy()->addMinutes(14),
                'preparing_at' => $createdAt->copy()->addMinutes(36),
                'ready_at' => $createdAt->copy()->addMinutes(42),
                'completed_at' => $createdAt->copy()->addMinutes(55),
                'pharmacist_name' => 'Hendra Wijaya',
                'pickup_deadline' => now('Asia/Jakarta')->setTime(21, 0)->utc(),
                'pickup_window_start' => now('Asia/Jakarta')->setTime(16, 0)->utc(),
                'pickup_window_end' => now('Asia/Jakarta')->setTime(18, 0)->utc(),
                'pickup_counter' => 'Kasir Resep',
            ]
        );

        $completedOrder->forceFill(['created_at' => $createdAt])->save();

        OrderItem::updateOrCreate(
            ['order_id' => $completedOrder->id, 'name' => 'Amoxicillin'],
            [
                'dosage' => '500 mg',
                'unit' => 'Strip',
                'quantity' => 2,
                'subtotal' => 33000,
            ]
        );

        $order->forceFill(['created_at' => $createdAt])->save();

        OrderItem::updateOrCreate(
            ['order_id' => $order->id, 'name' => 'Amoxicillin'],
            [
                'dosage' => '500 mg',
                'unit' => 'Strip',
                'quantity' => 2,
                'subtotal' => 33000,
            ]
        );
    }
}
