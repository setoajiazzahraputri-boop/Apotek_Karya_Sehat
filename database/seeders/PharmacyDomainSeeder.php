<?php

namespace Database\Seeders;

use App\Models\Medicine;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PharmacyProfile;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class PharmacyDomainSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('PharmacyDomainSeeder hanya boleh dijalankan pada environment local atau testing.');
        }

        $this->ensureDemoFiles();

        DB::transaction(function (): void {
            $medicines = $this->seedMedicines();
            $this->seedPharmacyProfile();
            $customers = $this->seedCustomers();
            $this->seedOrders($medicines, $customers);
        });
    }

    private function ensureDemoFiles(): void
    {
        $files = [
            'demo/prescriptions/AKS-202612-0002.svg' => 'prescriptions/AKS-202612-0002.svg',
            'demo/prescriptions/AKS-202612-0003.svg' => 'prescriptions/AKS-202612-0003.svg',
            'demo/prescriptions/AKS-202612-0006.svg' => 'prescriptions/AKS-202612-0006.svg',
            'demo/payment-proofs/AKS-202612-0003.svg' => 'payment-proofs/AKS-202612-0003.svg',
            'demo/payment-proofs/AKS-202612-0004.svg' => 'payment-proofs/AKS-202612-0004.svg',
            'demo/payment-proofs/AKS-202612-0006.svg' => 'payment-proofs/AKS-202612-0006.svg',
        ];

        foreach ($files as $storagePath => $assetPath) {
            if (Storage::disk('local')->exists($storagePath)) {
                continue;
            }

            $sourcePath = database_path('seeders/assets/'.$assetPath);
            if (! is_file($sourcePath)) {
                throw new RuntimeException("Berkas sumber demo tidak ditemukan: {$sourcePath}");
            }

            $contents = file_get_contents($sourcePath);
            if ($contents === false || ! Storage::disk('local')->put($storagePath, $contents)) {
                throw new RuntimeException("Berkas demo tidak dapat disalin ke storage privat: {$storagePath}");
            }
        }
    }

    /**
     * @return array<string, Medicine>
     */
    private function seedMedicines(): array
    {
        $definitions = [
            [
                'sku' => 'OBT-001',
                'name' => 'Paracetamol 500 mg',
                'category' => 'Demam & Nyeri',
                'type' => Medicine::TYPE_OTC,
                'unit' => 'strip',
                'price' => 4000,
                'stock' => 48,
            ],
            [
                'sku' => 'OBT-002',
                'name' => 'Amoxicillin 500 mg',
                'category' => 'Antibiotik',
                'type' => Medicine::TYPE_PRESCRIPTION,
                'unit' => 'strip',
                'price' => 16500,
                'stock' => 22,
            ],
            [
                'sku' => 'OBT-003',
                'name' => 'Ibuprofen 400 mg',
                'category' => 'Demam & Nyeri',
                'type' => Medicine::TYPE_OTC,
                'unit' => 'strip',
                'price' => 12000,
                'stock' => 30,
            ],
            [
                'sku' => 'OBT-004',
                'name' => 'Azithromycin 500 mg',
                'category' => 'Antibiotik',
                'type' => Medicine::TYPE_PRESCRIPTION,
                'unit' => 'strip',
                'price' => 58000,
                'stock' => 12,
            ],
            [
                'sku' => 'OBT-005',
                'name' => 'Sirup Batuk Herbal',
                'category' => 'Batuk & Flu',
                'type' => Medicine::TYPE_OTC,
                'unit' => 'botol',
                'price' => 37500,
                'stock' => 18,
            ],
            [
                'sku' => 'OBT-006',
                'name' => 'Cetirizine 10 mg',
                'category' => 'Alergi',
                'type' => Medicine::TYPE_PRESCRIPTION,
                'unit' => 'strip',
                'price' => 24000,
                'stock' => 26,
            ],
        ];

        $medicines = [];
        foreach ($definitions as $definition) {
            $medicines[$definition['sku']] = Medicine::updateOrCreate(
                ['sku' => $definition['sku']],
                $definition
            );
        }

        return $medicines;
    }

    private function seedPharmacyProfile(): void
    {
        PharmacyProfile::updateOrCreate(
            ['id' => 1],
            [
                'name' => 'Apotek Karya Sehat',
                'responsible_pharmacist' => 'apt. Tanjung, S.Farm. (SIPA 042/APJ/2024)',
                'operating_hours' => 'Senin-Sabtu 07.00-22.00 WIB; Minggu 07.00-21.00 WIB',
                'whatsapp_number' => '+62 811-2607-114',
                'address' => 'Jl. Jend. Sudirman No. 07, Berkoh, Kec. Purwokerto Selatan, Kabupaten Banyumas, Jawa Tengah 53146',
            ]
        );
    }

    /**
     * @return array<string, User>
     */
    private function seedCustomers(): array
    {
        $definitions = [
            ['email' => 'siti.rahmawati@apotek.test', 'name' => 'Siti Rahmawati'],
            ['email' => 'budi.santoso@apotek.test', 'name' => 'Budi Santoso'],
            ['email' => 'nadia.permata@apotek.test', 'name' => 'Nadia Permata'],
            ['email' => 'fairuz.putra@apotek.test', 'name' => 'Fairuz Nur Afif Edy Putra'],
            ['email' => 'dewi.lestari@apotek.test', 'name' => 'Dewi Lestari'],
            ['email' => 'agus.setiawan@apotek.test', 'name' => 'Agus Setiawan'],
        ];

        $customers = [];
        foreach ($definitions as $definition) {
            $customers[$definition['email']] = User::updateOrCreate(
                ['email' => $definition['email']],
                [
                    'name' => $definition['name'],
                    'password' => 'password123',
                    'role' => User::ROLE_CUSTOMER,
                ]
            );
        }

        return $customers;
    }

    /**
     * @param  array<string, Medicine>  $medicines
     * @param  array<string, User>  $customers
     */
    private function seedOrders(array $medicines, array $customers): void
    {
        $definitions = [
            [
                'code' => 'AKS-202612-0001',
                'customer' => 'siti.rahmawati@apotek.test',
                'status' => Order::STATUS_AWAITING_PAYMENT,
                'prescription_status' => 'not_required',
                'payment_status' => 'unpaid',
                'pickup_status' => 'not_ready',
                'items' => [['sku' => 'OBT-001', 'quantity' => 2]],
                'prescription' => null,
                'payment' => null,
            ],
            [
                'code' => 'AKS-202612-0002',
                'customer' => 'budi.santoso@apotek.test',
                'status' => Order::STATUS_AWAITING_PRESCRIPTION_REVIEW,
                'prescription_status' => 'pending',
                'payment_status' => 'unpaid',
                'pickup_status' => 'not_ready',
                'items' => [['sku' => 'OBT-002', 'quantity' => 2]],
                'prescription' => [
                    'status' => Prescription::STATUS_PENDING,
                    'file_path' => 'demo/prescriptions/AKS-202612-0002.svg',
                    'original_filename' => 'resep-budi.svg',
                    'mime_type' => 'image/svg+xml',
                ],
                'payment' => null,
            ],
            [
                'code' => 'AKS-202612-0003',
                'customer' => 'nadia.permata@apotek.test',
                'status' => Order::STATUS_AWAITING_PAYMENT_VERIFICATION,
                'prescription_status' => 'approved',
                'payment_status' => 'pending_verification',
                'pickup_status' => 'not_ready',
                'items' => [['sku' => 'OBT-004', 'quantity' => 1]],
                'prescription' => [
                    'status' => Prescription::STATUS_APPROVED,
                    'file_path' => 'demo/prescriptions/AKS-202612-0003.svg',
                    'original_filename' => 'resep-nadia.svg',
                    'mime_type' => 'image/svg+xml',
                ],
                'payment' => [
                    'method' => 'bank_transfer',
                    'status' => Payment::STATUS_PENDING,
                    'reference' => 'DEMO-TRANSFER-0003',
                    'evidence_path' => 'demo/payment-proofs/AKS-202612-0003.svg',
                    'uploaded_at' => '2026-12-13 15:32:00',
                    'paid_at' => null,
                    'review_note' => null,
                    'rejection_reason' => null,
                ],
            ],
            [
                'code' => 'AKS-202612-0004',
                'customer' => 'fairuz.putra@apotek.test',
                'status' => Order::STATUS_READY_FOR_PICKUP,
                'prescription_status' => 'not_required',
                'payment_status' => 'paid',
                'pickup_status' => 'ready',
                'items' => [['sku' => 'OBT-003', 'quantity' => 1]],
                'prescription' => null,
                'payment' => [
                    'method' => 'bank_transfer',
                    'status' => Payment::STATUS_APPROVED,
                    'reference' => 'DEMO-TRANSFER-0004',
                    'evidence_path' => 'demo/payment-proofs/AKS-202612-0004.svg',
                    'uploaded_at' => '2026-12-13 14:20:00',
                    'paid_at' => '2026-12-13 14:25:00',
                    'review_note' => 'Nominal dan bukti transfer sesuai.',
                    'rejection_reason' => null,
                ],
            ],
            [
                'code' => 'AKS-202612-0005',
                'customer' => 'dewi.lestari@apotek.test',
                'status' => Order::STATUS_COMPLETED,
                'prescription_status' => 'not_required',
                'payment_status' => 'paid',
                'pickup_status' => 'completed',
                'items' => [['sku' => 'OBT-005', 'quantity' => 1]],
                'prescription' => null,
                'payment' => [
                    'method' => 'cash',
                    'status' => Payment::STATUS_APPROVED,
                    'reference' => 'DEMO-CASH-0005',
                    'evidence_path' => null,
                    'uploaded_at' => null,
                    'paid_at' => '2026-12-13 13:15:00',
                    'review_note' => 'Pembayaran tunai diterima di apotek.',
                    'rejection_reason' => null,
                ],
            ],
            [
                'code' => 'AKS-202612-0006',
                'customer' => 'agus.setiawan@apotek.test',
                'status' => Order::STATUS_CANCELLED,
                'prescription_status' => 'rejected',
                'payment_status' => 'rejected',
                'pickup_status' => 'not_ready',
                'items' => [['sku' => 'OBT-002', 'quantity' => 1]],
                'prescription' => [
                    'status' => Prescription::STATUS_REJECTED,
                    'file_path' => 'demo/prescriptions/AKS-202612-0006.svg',
                    'original_filename' => 'resep-agus.svg',
                    'mime_type' => 'image/svg+xml',
                    'rejection_reason' => 'Informasi pada resep tidak terbaca.',
                ],
                'payment' => [
                    'method' => 'bank_transfer',
                    'status' => Payment::STATUS_REJECTED,
                    'amount' => 15000,
                    'reference' => 'DEMO-TRANSFER-0006',
                    'evidence_path' => 'demo/payment-proofs/AKS-202612-0006.svg',
                    'uploaded_at' => '2026-12-13 12:40:00',
                    'paid_at' => null,
                    'review_note' => 'Nominal bukti transfer tidak sesuai.',
                    'rejection_reason' => 'Nominal transfer lebih rendah dari tagihan.',
                ],
            ],
            [
                'code' => 'AKS-202612-0007',
                'customer' => 'siti.rahmawati@apotek.test',
                'status' => Order::STATUS_PROCESSING,
                'prescription_status' => 'not_required',
                'payment_status' => 'paid',
                'pickup_status' => 'not_ready',
                'items' => [['sku' => 'OBT-001', 'quantity' => 3]],
                'prescription' => null,
                'payment' => [
                    'method' => 'cash',
                    'status' => Payment::STATUS_APPROVED,
                    'reference' => 'DEMO-CASH-0007',
                    'evidence_path' => null,
                    'uploaded_at' => null,
                    'paid_at' => '2026-12-13 15:10:00',
                    'review_note' => 'Pembayaran tunai diterima di apotek.',
                    'rejection_reason' => null,
                ],
            ],
        ];

        foreach ($definitions as $definition) {
            $lineItems = [];
            $totalAmount = 0;
            foreach ($definition['items'] as $item) {
                $medicine = $medicines[$item['sku']];
                $subtotal = $medicine->price * $item['quantity'];
                $totalAmount += $subtotal;
                $lineItems[] = [
                    'medicine' => $medicine,
                    'quantity' => $item['quantity'],
                    'subtotal' => $subtotal,
                ];
            }

            $customer = $customers[$definition['customer']];
            $order = Order::updateOrCreate(
                ['code' => $definition['code']],
                [
                    'user_id' => $customer->id,
                    'recipient_name' => $customer->name,
                    'recipient_phone' => '+62 812-0000-'.substr($definition['code'], -4),
                    'status' => $definition['status'],
                    'prescription_status' => $definition['prescription_status'],
                    'payment_status' => $definition['payment_status'],
                    'pickup_status' => $definition['pickup_status'],
                    'total_amount' => $totalAmount,
                    'notes' => null,
                    'rejection_reason' => $definition['status'] === Order::STATUS_CANCELLED
                        ? 'Resep dan pembayaran tidak dapat diverifikasi.'
                        : null,
                    'placed_at' => '2026-12-13 12:00:00',
                    'payment_verified_at' => $definition['payment_status'] === 'paid'
                        ? '2026-12-13 14:25:00'
                        : null,
                    'ready_for_pickup_at' => in_array($definition['pickup_status'], ['ready', 'completed'], true)
                        ? '2026-12-13 15:00:00'
                        : null,
                    'picked_up_at' => $definition['pickup_status'] === 'completed'
                        ? '2026-12-13 15:15:00'
                        : null,
                    'picked_up_by' => $definition['pickup_status'] === 'completed' ? $customer->name : null,
                ]
            );

            foreach ($lineItems as $index => $line) {
                $medicine = $line['medicine'];
                OrderItem::updateOrCreate(
                    ['order_id' => $order->id, 'line_number' => $index + 1],
                    [
                        'medicine_id' => $medicine->id,
                        'medicine_sku' => $medicine->sku,
                        'medicine_name' => $medicine->name,
                        'medicine_type' => $medicine->type,
                        'quantity' => $line['quantity'],
                        'unit' => $medicine->unit,
                        'unit_price' => $medicine->price,
                        'subtotal' => $line['subtotal'],
                    ]
                );
            }
            $order->items()->whereNotIn('line_number', range(1, count($lineItems)))->delete();

            if ($definition['prescription']) {
                $prescription = $definition['prescription'];
                Prescription::updateOrCreate(
                    ['order_id' => $order->id, 'file_path' => $prescription['file_path']],
                    [
                        'uploaded_by' => $customer->id,
                        'status' => $prescription['status'],
                        'original_filename' => $prescription['original_filename'],
                        'mime_type' => $prescription['mime_type'],
                        'file_size' => Storage::disk('local')->size($prescription['file_path']),
                        'review_note' => null,
                        'rejection_reason' => $prescription['rejection_reason'] ?? null,
                        'uploaded_at' => '2026-12-13 12:10:00',
                        'reviewed_at' => $prescription['status'] === Prescription::STATUS_PENDING
                            ? null
                            : '2026-12-13 13:00:00',
                    ]
                );
            }

            if ($definition['payment']) {
                $payment = $definition['payment'];
                Payment::updateOrCreate(
                    ['reference' => $payment['reference']],
                    [
                        'order_id' => $order->id,
                        'method' => $payment['method'],
                        'status' => $payment['status'],
                        'amount' => $payment['amount'] ?? $totalAmount,
                        'destination_account' => 'BCA Apotek Karya Sehat',
                        'evidence_path' => $payment['evidence_path'],
                        'review_note' => $payment['review_note'],
                        'rejection_reason' => $payment['rejection_reason'],
                        'uploaded_at' => $payment['uploaded_at'],
                        'reviewed_at' => $payment['status'] === Payment::STATUS_PENDING
                            ? null
                            : '2026-12-13 14:25:00',
                        'paid_at' => $payment['paid_at'],
                    ]
                );
            }
        }
    }
}
