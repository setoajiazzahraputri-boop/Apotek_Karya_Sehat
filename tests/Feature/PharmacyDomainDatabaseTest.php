<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PharmacyProfile;
use App\Models\User;
use Database\Seeders\PharmacyDomainSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PharmacyDomainDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_loads_admin_and_pharmacy_demo_data(): void
    {
        $this->seed();

        $this->assertDatabaseHas('users', [
            'email' => 'admin@apotek.test',
            'role' => 'admin',
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'siti.rahmawati@apotek.test',
            'role' => User::ROLE_CUSTOMER,
        ]);
        $this->assertDatabaseHas('orders', ['code' => 'AKS-202612-0001']);
    }

    public function test_domain_seeder_is_repeatable_and_creates_consistent_order_snapshots(): void
    {
        $this->seed(PharmacyDomainSeeder::class);
        $this->seed(PharmacyDomainSeeder::class);

        $this->assertSame(6, Medicine::count());
        $this->assertSame(1, PharmacyProfile::count());
        $this->assertSame(7, Order::count());
        $this->assertSame(3, Order::where('payment_status', 'paid')->count());

        $orders = Order::with(['customer', 'items.medicine', 'prescriptions', 'payments'])->get();
        foreach ($orders as $order) {
            $this->assertNotNull($order->customer);
            $this->assertSame(
                $order->total_amount,
                $order->items->sum('subtotal'),
                "Order {$order->code} total must match its item snapshots."
            );

            foreach ($order->items as $item) {
                $this->assertSame($item->medicine_name, $item->medicine->name);
                $this->assertSame($item->medicine_sku, $item->medicine->sku);
                $this->assertSame($item->unit_price * $item->quantity, $item->subtotal);
            }
        }

        $this->assertDatabaseHas('orders', [
            'code' => 'AKS-202612-0003',
            'status' => Order::STATUS_AWAITING_PAYMENT_VERIFICATION,
            'total_amount' => 58000,
        ]);
        $this->assertDatabaseHas('payments', [
            'reference' => 'DEMO-TRANSFER-0003',
            'status' => 'pending',
            'amount' => 58000,
        ]);
        $this->assertDatabaseHas('prescriptions', [
            'original_filename' => 'resep-budi.svg',
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('payments', [
            'reference' => 'DEMO-TRANSFER-0006',
            'amount' => 15000,
            'rejection_reason' => 'Nominal transfer lebih rendah dari tagihan.',
        ]);
    }

    public function test_role_migration_converts_legacy_roles_to_customer(): void
    {
        $user = User::factory()->create(['role' => 'pelanggan']);
        $migration = require database_path('migrations/2026_12_15_000001_normalize_user_roles.php');

        $migration->up();

        $this->assertSame(User::ROLE_CUSTOMER, $user->fresh()->role);
    }

    public function test_order_history_keeps_snapshots_when_catalog_medicine_is_deleted(): void
    {
        $this->seed(PharmacyDomainSeeder::class);
        $item = OrderItem::where('medicine_sku', 'OBT-001')->firstOrFail();
        $medicine = $item->medicine;

        $medicine->delete();

        $item->refresh();
        $this->assertNull($item->medicine_id);
        $this->assertSame('Paracetamol 500 mg', $item->medicine_name);
        $this->assertSame(4000, $item->unit_price);
    }

    public function test_domain_seeder_copies_demo_documents_to_private_storage(): void
    {
        Storage::fake('local');

        $this->seed(PharmacyDomainSeeder::class);

        Storage::disk('local')->assertExists('demo/prescriptions/AKS-202612-0002.svg');
        Storage::disk('local')->assertExists('demo/payment-proofs/AKS-202612-0003.svg');
    }
}
