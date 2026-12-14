<?php

namespace App\Services;

use App\Models\Medicine;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class OrderInventoryService
{
    public function deductForProcessing(int $orderId): void
    {
        DB::transaction(function () use ($orderId): void {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);

            abort_unless($order->status === Order::STATUS_PROCESSING, 409, 'Stok hanya dapat dipotong untuk pesanan yang sedang diproses.');
            abort_if($order->inventory_restored_at !== null, 409, 'Stok pesanan ini sudah dikembalikan.');

            if ($order->inventory_deducted_at !== null) {
                return;
            }

            $items = $order->items()
                ->orderBy('medicine_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            abort_if($items->isEmpty(), 409, 'Pesanan tidak memiliki item obat untuk dipotong stoknya.');

            foreach ($items->groupBy('medicine_id')->sortKeys() as $itemGroup) {
                $medicineId = $itemGroup->first()->medicine_id;
                abort_if($medicineId === null, 409, 'Data obat pada item pesanan tidak tersedia; stok tidak dapat dipotong.');

                $medicine = Medicine::query()->whereKey($medicineId)->lockForUpdate()->first();
                abort_if($medicine === null, 409, 'Data obat tidak ditemukan; stok tidak dapat dipotong.');

                $quantity = (int) $itemGroup->sum('quantity');
                abort_unless(
                    $medicine->stock >= $quantity,
                    409,
                    "Stok {$medicine->name} tidak mencukupi. Tersedia {$medicine->stock}, dibutuhkan {$quantity}."
                );

                $medicine->stock -= $quantity;
                $medicine->save();
            }

            $order->inventory_deducted_at = now();
            $order->save();
        }, 3);
    }

    public function cancelOrder(int $orderId): void
    {
        DB::transaction(function () use ($orderId): void {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            abort_unless($order->status !== Order::STATUS_COMPLETED, 409, 'Pesanan yang sudah selesai tidak dapat dibatalkan.');
            abort_unless($order->status !== Order::STATUS_CANCELLED, 409, 'Pesanan sudah dibatalkan.');

            if ($order->inventory_deducted_at !== null && $order->inventory_restored_at === null) {
                $items = $order->items()
                    ->orderBy('medicine_id')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();
                abort_if($items->isEmpty(), 409, 'Item obat pesanan tidak ditemukan; stok tidak dapat dikembalikan.');

                foreach ($items->groupBy('medicine_id')->sortKeys() as $itemGroup) {
                    $medicineId = $itemGroup->first()->medicine_id;
                    abort_if($medicineId === null, 409, 'Data obat pada item pesanan tidak tersedia; stok tidak dapat dikembalikan.');

                    $medicine = Medicine::query()->whereKey($medicineId)->lockForUpdate()->first();
                    abort_if($medicine === null, 409, 'Data obat tidak ditemukan; stok tidak dapat dikembalikan.');

                    $quantity = (int) $itemGroup->sum('quantity');
                    abort_unless(
                        $medicine->stock <= 4_294_967_295 - $quantity,
                        409,
                        "Stok {$medicine->name} tidak dapat dikembalikan karena melebihi batas penyimpanan."
                    );

                    $medicine->stock += $quantity;
                    $medicine->save();
                }

                $order->inventory_restored_at = now();
            }

            $order->status = Order::STATUS_CANCELLED;
            $order->save();
        }, 3);
    }
}
