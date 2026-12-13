<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use App\Services\OrderInventoryService;
use Database\Seeders\PharmacyDomainSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminInventoryStockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PharmacyDomainSeeder::class);
    }

    public function test_processing_order_atomically_deducts_sufficient_stock(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $order = Order::where('code', 'AKS-202612-0001')->firstOrFail();
        $order->update(['payment_status' => 'paid']);

        $this->actingAs($admin)
            ->post(route('admin.orders.process', $order->code))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('medicines', [
            'sku' => 'OBT-001',
            'stock' => 46,
        ]);
        $this->assertNotNull($order->fresh()->inventory_deducted_at);
    }

    public function test_processing_order_fails_without_enough_stock_and_rolls_back_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $order = Order::where('code', 'AKS-202612-0001')->firstOrFail();
        $insufficientMedicine = Medicine::where('sku', 'OBT-003')->firstOrFail();
        $insufficientMedicine->update(['stock' => 0]);
        OrderItem::create([
            'order_id' => $order->id,
            'medicine_id' => $insufficientMedicine->id,
            'line_number' => 2,
            'medicine_sku' => $insufficientMedicine->sku,
            'medicine_name' => $insufficientMedicine->name,
            'medicine_type' => $insufficientMedicine->type,
            'quantity' => 1,
            'unit' => $insufficientMedicine->unit,
            'unit_price' => $insufficientMedicine->price,
            'subtotal' => $insufficientMedicine->price,
        ]);
        $order->update(['payment_status' => 'paid']);

        $this->actingAs($admin)
            ->post(route('admin.orders.process', $order->code))
            ->assertStatus(409);

        $this->assertDatabaseHas('medicines', ['sku' => 'OBT-001', 'stock' => 48]);
        $this->assertDatabaseHas('medicines', ['id' => $insufficientMedicine->id, 'stock' => 0]);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_AWAITING_PAYMENT,
            'inventory_deducted_at' => null,
        ]);
    }

    public function test_stock_deduction_is_idempotent_when_processing_is_retried(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $order = Order::where('code', 'AKS-202612-0001')->firstOrFail();
        $order->update(['payment_status' => 'paid']);

        $this->actingAs($admin)
            ->post(route('admin.orders.process', $order->code))
            ->assertSessionHas('status');

        $deductedAt = $order->fresh()->inventory_deducted_at;
        app(OrderInventoryService::class)->deductForProcessing($order->id);

        $this->assertSame(46, Medicine::where('sku', 'OBT-001')->value('stock'));
        $this->assertSame($deductedAt->toDateTimeString(), $order->fresh()->inventory_deducted_at->toDateTimeString());
    }

    public function test_cancellation_restores_deducted_stock_once(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $order = Order::where('code', 'AKS-202612-0001')->firstOrFail();
        $order->update(['payment_status' => 'paid']);

        $this->actingAs($admin)
            ->post(route('admin.orders.process', $order->code))
            ->assertSessionHas('status');

        $this->actingAs($admin)
            ->delete(route('admin.medicine-profile.medicines.destroy', 'OBT-001'))
            ->assertStatus(409);

        $this->actingAs($admin)
            ->post(route('admin.orders.cancel', $order->code))
            ->assertRedirect(route('admin.orders', ['order' => $order->code]))
            ->assertSessionHas('status');

        $restoredAt = $order->fresh()->inventory_restored_at;
        $this->actingAs($admin)
            ->post(route('admin.orders.cancel', $order->code))
            ->assertStatus(409);

        $this->assertSame(48, Medicine::where('sku', 'OBT-001')->value('stock'));
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_CANCELLED,
        ]);
        $this->assertSame($restoredAt->toDateTimeString(), $order->fresh()->inventory_restored_at->toDateTimeString());
    }

    public function test_admin_cannot_cancel_completed_or_already_cancelled_orders(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        foreach ([
            ['code' => 'AKS-202612-0005', 'status' => Order::STATUS_COMPLETED],
            ['code' => 'AKS-202612-0006', 'status' => Order::STATUS_CANCELLED],
        ] as $case) {
            $order = Order::where('code', $case['code'])->firstOrFail();

            $this->post(route('admin.orders.cancel', $order->code))
                ->assertStatus(409);

            $this->assertDatabaseHas('orders', [
                'id' => $order->id,
                'status' => $case['status'],
            ]);
        }
    }

    public function test_payment_approval_deducts_stock_and_rolls_back_when_stock_is_insufficient(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $payment = Payment::where('reference', 'DEMO-TRANSFER-0003')->firstOrFail();
        $medicine = Medicine::where('sku', 'OBT-004')->firstOrFail();
        $medicine->update(['stock' => 0]);

        $this->actingAs($admin)
            ->post(route('admin.payment-verification.review', $payment), [
                'decision' => Payment::STATUS_APPROVED,
                'verification' => ['amount-matches', 'destination-matches', 'evidence-clear'],
            ])
            ->assertStatus(409);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => Payment::STATUS_PENDING,
        ]);
        $this->assertDatabaseHas('orders', [
            'id' => $payment->order_id,
            'status' => Order::STATUS_AWAITING_PAYMENT_VERIFICATION,
            'payment_status' => 'pending_verification',
            'inventory_deducted_at' => null,
        ]);
        $this->assertDatabaseHas('medicines', ['id' => $medicine->id, 'stock' => 0]);
    }

    public function test_prescription_approval_deducts_stock_when_it_moves_a_paid_order_to_processing(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $order = Order::where('code', 'AKS-202612-0002')->firstOrFail();
        $medicine = Medicine::where('sku', 'OBT-002')->firstOrFail();
        $order->update(['payment_status' => 'paid']);

        $this->actingAs($admin)
            ->post(route('admin.orders.prescription.approve', $order->code), [
                'verification' => ['patient-identity', 'medicine-match', 'prescription-valid'],
                'review_note' => 'Resep jelas dan sesuai.',
            ])
            ->assertRedirect(route('admin.orders', ['order' => $order->code]));

        $this->assertDatabaseHas('medicines', ['id' => $medicine->id, 'stock' => 20]);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_PROCESSING,
        ]);
        $this->assertNotNull($order->fresh()->inventory_deducted_at);
    }
}
