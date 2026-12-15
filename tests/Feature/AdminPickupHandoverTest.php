<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Database\Seeders\PharmacyDomainSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminPickupHandoverTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PharmacyDomainSeeder::class);
    }

    public function test_admin_can_view_pickup_queue_and_selected_handover_details(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.pickup-handover'));

        $response->assertOk();
        $response->assertSee('Serah Terima Pengambilan');
        $response->assertSee('Sedang disiapkan');
        $response->assertSee('Siap diambil di loket');
        $response->assertSee('Selesai diambil hari ini');
        $response->assertSee('Siap Diambil (');
        $response->assertSee('#AKS-202612-0004');
        $response->assertDontSee('#AKS-202612-0003');
        $response->assertSee('Fairuz Nur Afif Edy Putra');
        $response->assertSee('Tidak memerlukan resep');
        $response->assertSee('Daftar periksa penyerahan obat');
        $response->assertSee('Tandai Pesanan Diambil Selesai');
        $response->assertSee('Catat Permintaan Pengingat WhatsApp');
        $response->assertSee('aria-current="page"', false);
        $response->assertSee(route('admin.pickup-handover'));
    }

    public function test_admin_can_mark_an_eligible_processing_order_ready_for_pickup(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $order = Order::where('code', 'AKS-202612-0007')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.pickup-handover', [
                'status' => 'preparing',
                'order' => $order->code,
            ]))
            ->assertOk()
            ->assertSee('Tandai Siap Diambil');

        $this->actingAs($admin)
            ->post(route('admin.pickup-handover.ready', $order->code))
            ->assertRedirect(route('admin.pickup-handover', [
                'status' => 'ready',
                'order' => $order->code,
            ]))
            ->assertSessionHas('status');

        $order->refresh();
        $this->assertSame(Order::STATUS_READY_FOR_PICKUP, $order->status);
        $this->assertSame('ready', $order->pickup_status);
        $this->assertNotNull($order->ready_for_pickup_at);
    }

    public function test_admin_cannot_mark_an_order_ready_without_paid_and_valid_prescription_states(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $order = Order::where('code', 'AKS-202612-0007')->firstOrFail();
        $this->actingAs($admin);

        $order->update(['payment_status' => 'unpaid']);
        $this->post(route('admin.pickup-handover.ready', $order->code))->assertStatus(409);

        $order->update([
            'payment_status' => 'paid',
            'prescription_status' => 'pending',
        ]);
        $this->post(route('admin.pickup-handover.ready', $order->code))->assertStatus(409);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_PROCESSING,
            'pickup_status' => 'not_ready',
        ]);
    }

    public function test_order_awaiting_payment_verification_cannot_be_completed_and_explains_conflict(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $order = Order::where('code', 'AKS-202612-0003')->firstOrFail();
        $message = 'Pesanan belum dapat diselesaikan. Pastikan statusnya siap diambil, pembayaran lunas, dan resep disetujui atau tidak diwajibkan.';

        $this->actingAs($admin)
            ->followingRedirects()
            ->post(route('admin.pickup-handover.complete', $order->code), [
                'checks' => ['order-code', 'recipient-identity', 'usage-instructions'],
            ])
            ->assertOk()
            ->assertSee($message);

        $this->withHeader('Accept', 'application/json')
            ->post(route('admin.pickup-handover.complete', $order->code), [
                'checks' => ['order-code', 'recipient-identity', 'usage-instructions'],
            ])
            ->assertStatus(409)
            ->assertJsonPath('message', $message);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_AWAITING_PAYMENT_VERIFICATION,
            'payment_status' => 'pending_verification',
            'pickup_status' => 'not_ready',
            'prescription_status' => 'approved',
        ]);
    }

    public function test_completion_requires_paid_order_and_approved_or_unneeded_prescription(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $order = Order::where('code', 'AKS-202612-0004')->firstOrFail();
        $this->actingAs($admin);

        $order->update(['payment_status' => 'pending_verification']);
        $this->post(route('admin.pickup-handover.complete', $order->code), [
            'checks' => ['order-code', 'recipient-identity', 'usage-instructions'],
        ])->assertRedirect()->assertSessionHas('error');

        $order->update([
            'payment_status' => 'paid',
            'prescription_status' => 'pending',
        ]);
        $this->post(route('admin.pickup-handover.complete', $order->code), [
            'checks' => ['order-code', 'recipient-identity', 'usage-instructions'],
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_READY_FOR_PICKUP,
            'pickup_status' => 'ready',
            'payment_status' => 'paid',
            'prescription_status' => 'pending',
        ]);
    }

    public function test_admin_can_complete_handover_after_all_requirements_are_met(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $order = Order::where('code', 'AKS-202612-0004')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.pickup-handover.complete', $order->code), [
                'checks' => ['order-code', 'recipient-identity', 'usage-instructions'],
            ])
            ->assertRedirect(route('admin.pickup-handover', [
                'status' => 'completed',
                'order' => $order->code,
            ]))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_COMPLETED,
            'pickup_status' => 'completed',
            'payment_status' => 'paid',
            'prescription_status' => 'not_required',
        ]);
    }

    public function test_reminder_records_request_and_redirects_to_encoded_whatsapp_url(): void
    {
        Carbon::setTestNow('2026-12-15 10:00:00');
        $admin = User::factory()->create(['role' => 'admin']);
        $order = Order::where('code', 'AKS-202612-0004')->firstOrFail();
        $order->update([
            'recipient_phone' => '(0812) 3456-7890',
            'ready_for_pickup_at' => Carbon::parse('2026-12-15 09:30:00'),
        ]);
        $message = 'Halo, pesanan '.$order->code.' sudah siap diambil. Jadwal: 15 Dec 2026, 09.30 WIB. Lokasi: Loket resep Apotek Karya Sehat. Mohon tunjukkan kode pesanan saat pengambilan. Terima kasih.';

        $response = $this->actingAs($admin)
            ->post(route('admin.pickup-handover.reminder', $order->code));

        $response->assertRedirect(
            'https://api.whatsapp.com/send/?phone=6281234567890&text='.rawurlencode($message).'&type=phone_number&app_absent=0'
        );
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'reminder_requested_by' => $admin->id,
            'reminder_requested_at' => now(),
        ]);
        Carbon::setTestNow();
    }

    public function test_reminder_with_missing_or_invalid_phone_returns_clear_feedback_without_recording(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $order = Order::where('code', 'AKS-202612-0004')->firstOrFail();
        $order->update(['recipient_phone' => 'not a valid number']);

        $this->actingAs($admin)
            ->followingRedirects()
            ->post(route('admin.pickup-handover.reminder', $order->code))
            ->assertOk()
            ->assertSee('Pengingat WhatsApp tidak dapat dibuat karena nomor pelanggan kosong atau tidak valid.');

        $this->assertDatabaseMissing('orders', [
            'id' => $order->id,
            'reminder_requested_by' => $admin->id,
        ]);
    }

    public function test_cancelled_order_cannot_be_completed_even_with_stale_ready_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $order = Order::where('code', 'AKS-202612-0006')->firstOrFail();
        $order->update([
            'pickup_status' => 'ready',
            'payment_status' => 'paid',
            'prescription_status' => 'approved',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.pickup-handover.complete', $order->code), [
                'checks' => ['order-code', 'recipient-identity', 'usage-instructions'],
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_CANCELLED,
            'pickup_status' => 'ready',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.pickup-handover', ['status' => 'ready']))
            ->assertOk()
            ->assertDontSee('#'.$order->code);
    }

    public function test_non_admin_cannot_open_pickup_handover(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $this->actingAs($customer)
            ->get(route('admin.pickup-handover'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login_for_pickup_handover(): void
    {
        $this->get(route('admin.pickup-handover'))
            ->assertRedirect(route('login'));
    }
}
