<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\PharmacyDomainSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPaymentVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PharmacyDomainSeeder::class);
    }

    public function test_admin_can_view_the_payment_queue_and_selected_payment_detail(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.payment-verification', ['status' => 'all']));

        $response->assertOk();
        $response->assertSee('Verifikasi Pembayaran');
        $response->assertSee('Cocokkan bukti transfer bank atau E-Wallet pelanggan dengan mutasi rekening apotek.');
        $response->assertSee('Menunggu Verifikasi');
        $response->assertSee('Disetujui hari ini');
        $response->assertSee('Ditolak hari ini');
        $response->assertSee('#AKS-202612-0003');
        $response->assertSee('#AKS-202612-0004');
        $response->assertSee('#AKS-202612-0006');
        $response->assertSee('Nadia Permata');
        $response->assertSee('BCA Apotek Karya Sehat');
        $response->assertSee('Nominal sama dengan tagihan');
        $response->assertSee('Catatan Pemeriksaan / Alasan Tolak');
        $response->assertSee('payments-nav-active');
        $response->assertSee(route('admin.payment-verification'));
    }

    public function test_non_admin_cannot_open_payment_verification(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $this->actingAs($customer)
            ->get(route('admin.payment-verification'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login_for_payment_verification(): void
    {
        $this->get(route('admin.payment-verification'))
            ->assertRedirect(route('login'));
    }

    public function test_pending_payment_cannot_be_rejected_after_order_is_paid(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $payment = Payment::where('reference', 'DEMO-TRANSFER-0003')->firstOrFail();
        $payment->order->update(['payment_status' => 'paid']);

        $this->actingAs($admin)
            ->post(route('admin.payment-verification.review', $payment), [
                'decision' => Payment::STATUS_REJECTED,
                'review_note' => 'Catatan penolakan.',
            ])
            ->assertStatus(409);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => Payment::STATUS_PENDING,
        ]);
        $this->assertDatabaseHas('orders', [
            'id' => $payment->order_id,
            'payment_status' => 'paid',
        ]);
    }

    public function test_pending_payment_cannot_be_rejected_if_another_payment_is_approved(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $payment = Payment::where('reference', 'DEMO-TRANSFER-0003')->firstOrFail();

        Payment::create([
            'order_id' => $payment->order_id,
            'method' => 'bank_transfer',
            'status' => Payment::STATUS_APPROVED,
            'amount' => $payment->amount,
            'reference' => 'TEST-APPROVED-DUPLICATE',
            'destination_account' => 'BCA Apotek Karya Sehat',
            'reviewed_at' => now(),
            'paid_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.payment-verification.review', $payment), [
                'decision' => Payment::STATUS_REJECTED,
                'review_note' => 'Catatan penolakan.',
            ])
            ->assertStatus(409);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => Payment::STATUS_PENDING,
        ]);
        $this->assertDatabaseHas('orders', [
            'id' => $payment->order_id,
            'payment_status' => 'pending_verification',
        ]);
        $this->assertDatabaseHas('payments', [
            'reference' => 'TEST-APPROVED-DUPLICATE',
            'status' => Payment::STATUS_APPROVED,
        ]);
    }

    public function test_pending_payment_cannot_be_approved_after_order_is_paid(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $payment = Payment::where('reference', 'DEMO-TRANSFER-0003')->firstOrFail();
        $payment->order->update(['payment_status' => 'paid']);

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
    }

    public function test_pending_payment_cannot_be_approved_if_another_payment_is_already_approved(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $payment = Payment::where('reference', 'DEMO-TRANSFER-0003')->firstOrFail();

        Payment::create([
            'order_id' => $payment->order_id,
            'method' => 'bank_transfer',
            'status' => Payment::STATUS_APPROVED,
            'amount' => $payment->amount,
            'reference' => 'TEST-APPROVED-ALREADY',
            'destination_account' => 'BCA Apotek Karya Sehat',
            'reviewed_at' => now(),
            'paid_at' => now(),
        ]);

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
    }

    public function test_payment_review_cannot_regress_an_order_already_ready_for_pickup(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $payment = Payment::where('reference', 'DEMO-TRANSFER-0003')->firstOrFail();
        $payment->order->update([
            'status' => Order::STATUS_READY_FOR_PICKUP,
            'pickup_status' => 'ready',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.payment-verification.review', $payment), [
                'decision' => Payment::STATUS_APPROVED,
                'verification' => ['amount-matches', 'destination-matches', 'evidence-clear'],
            ])
            ->assertStatus(409);

        $this->assertDatabaseHas('orders', [
            'id' => $payment->order_id,
            'status' => Order::STATUS_READY_FOR_PICKUP,
            'pickup_status' => 'ready',
        ]);
        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => Payment::STATUS_PENDING,
        ]);
    }

    public function test_payment_rejection_preserves_pending_prescription_review_stage(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $order = Order::where('code', 'AKS-202612-0002')->firstOrFail();
        $payment = Payment::create([
            'order_id' => $order->id,
            'method' => 'bank_transfer',
            'status' => Payment::STATUS_PENDING,
            'amount' => $order->total_amount,
            'reference' => 'TEST-PRESCRIPTION-REJECT',
            'destination_account' => 'BCA Apotek Karya Sehat',
            'uploaded_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.payment-verification.review', $payment), [
                'decision' => Payment::STATUS_REJECTED,
                'review_note' => 'Bukti transfer tidak sesuai.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_AWAITING_PRESCRIPTION_REVIEW,
            'prescription_status' => 'pending',
            'payment_status' => 'rejected',
        ]);
    }

    public function test_cancelled_order_payment_is_not_counted_or_actionable_in_pending_queue(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $order = Order::where('code', 'AKS-202612-0001')->firstOrFail();
        $payment = Payment::create([
            'order_id' => $order->id,
            'method' => 'bank_transfer',
            'status' => Payment::STATUS_PENDING,
            'amount' => $order->total_amount,
            'reference' => 'TEST-CANCELLED-PENDING',
            'destination_account' => 'BCA Apotek Karya Sehat',
            'uploaded_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.orders.cancel', $order->code))
            ->assertRedirect();

        $pendingQueue = $this->get(route('admin.payment-verification', ['status' => 'pending']));
        $pendingQueue->assertOk();
        $pendingQueue->assertDontSee('#'.$order->code);
        $pendingQueue->assertViewHas('metrics', fn (array $metrics): bool => $metrics['pending'] === 1);

        $paymentDetail = $this->get(route('admin.payment-verification', [
            'status' => 'all',
            'payment' => $payment->id,
        ]));
        $paymentDetail->assertOk();
        $paymentDetail->assertSee('Pesanan sudah dibatalkan; pembayaran ini tidak dapat diverifikasi.');
        $paymentDetail->assertDontSee('name="decision"', false);
        $paymentDetail->assertViewHas('selectedPayment', fn (array $selectedPayment): bool => ! $selectedPayment['canReview']);
    }
}
