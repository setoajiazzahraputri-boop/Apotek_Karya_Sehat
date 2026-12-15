<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_orders_page(): void
    {
        $this->get(route('pesanan.index'))
            ->assertRedirect(route('login'));
    }

    public function test_admin_cannot_access_customer_orders_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('pesanan.index'))
            ->assertForbidden();
    }

    public function test_customer_sees_only_their_own_orders(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $otherCustomer = User::factory()->create(['role' => 'customer']);

        $customerOrder = Order::create([
            'user_id' => $customer->id,
            'reference' => '#AKS-1001',
            'title' => 'Amoxicillin 500 mg',
            'details' => '2 strip · Ambil di apotek',
            'status' => 'Sedang disiapkan',
            'total' => 35000,
        ]);
        Order::create([
            'user_id' => $otherCustomer->id,
            'reference' => '#AKS-1002',
            'title' => 'Paracetamol',
            'details' => '1 strip',
            'status' => 'Selesai',
            'total' => 12000,
        ]);

        $this->actingAs($customer)
            ->get(route('pesanan.index'))
            ->assertOk()
            ->assertSee(route('profile'))
            ->assertSee(route('pesanan.index'))
            ->assertSee(route('pesanan.show', ['order' => $customerOrder]))
            ->assertSee('#AKS-1001')
            ->assertSee('Amoxicillin 500 mg')
            ->assertDontSee('#AKS-1002')
            ->assertDontSee('Paracetamol');
    }

    public function test_customer_can_track_their_own_order(): void
    {
        $customer = User::factory()->create([
            'name' => 'Fairuz Customer',
            'phone' => '0813-4567-8890',
            'role' => 'customer',
        ]);
        $order = Order::create([
            'user_id' => $customer->id,
            'reference' => '#AKS-2410',
            'title' => 'Amoxicillin',
            'details' => '2 strip · Ambil di apotek',
            'status' => 'Sedang disiapkan apoteker',
            'total' => 35000,
            'verified_at' => now()->subMinutes(20),
            'payment_confirmed_at' => now()->subMinutes(10),
            'preparing_at' => now()->subMinutes(5),
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'name' => 'Amoxicillin',
            'dosage' => '500 mg',
            'unit' => 'Strip',
            'quantity' => 2,
            'subtotal' => 33000,
        ]);

        $this->actingAs($customer)
            ->get(route('pesanan.show', ['order' => $order]))
            ->assertOk()
            ->assertSee('Pelacakan Pesanan')
            ->assertSee('#AKS-2410')
            ->assertSee('Fairuz Customer')
            ->assertSee('0813-4567-8890')
            ->assertSee('Amoxicillin')
            ->assertSee('Sedang berlangsung')
            ->assertSee('Rp 35.000');
    }

    public function test_customer_cannot_track_another_customer_order(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $otherCustomer = User::factory()->create(['role' => 'customer']);
        $order = Order::create([
            'user_id' => $otherCustomer->id,
            'reference' => '#AKS-9999',
            'title' => 'Paracetamol',
            'status' => 'Pesanan selesai',
            'total' => 12000,
        ]);

        $this->actingAs($customer)
            ->get(route('pesanan.show', ['order' => $order]))
            ->assertNotFound();
    }

    public function test_customer_can_open_notification_preview_for_their_order(): void
    {
        $customer = User::factory()->create([
            'name' => 'Fairuz Customer',
            'phone' => '0813-4567-8890',
            'role' => 'customer',
        ]);
        $order = Order::create([
            'user_id' => $customer->id,
            'reference' => '#AKS-2410',
            'title' => 'Amoxicillin',
            'status' => 'ready_for_pickup',
            'payment_method' => 'qris',
            'payment_status' => 'paid',
            'total' => 35000,
            'payment_confirmed_at' => now()->subMinutes(20),
            'ready_at' => now()->subMinutes(5),
        ]);

        $this->actingAs($customer)
            ->get(route('pesanan.notification', ['order' => $order]))
            ->assertOk()
            ->assertSee('WhatsApp Desktop')
            ->assertSee('Pembayaran Lunas')
            ->assertSee('Siap Diambil')
            ->assertSee(route('pesanan.show', ['order' => $order]))
            ->assertSee('Buka Peta Lokasi');
    }

    public function test_notification_preview_defaults_to_latest_customer_order(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $older = Order::create([
            'user_id' => $customer->id,
            'reference' => '#AKS-1001',
            'title' => 'Older',
            'status' => 'ready_for_pickup',
            'payment_status' => 'paid',
            'total' => 10000,
        ]);
        $latest = Order::create([
            'user_id' => $customer->id,
            'reference' => '#AKS-1002',
            'title' => 'Latest',
            'status' => 'ready_for_pickup',
            'payment_status' => 'paid',
            'total' => 20000,
        ]);

        $this->actingAs($customer)
            ->get(route('pesanan.notification'))
            ->assertOk()
            ->assertSee($latest->reference)
            ->assertDontSee($older->reference);
    }

    public function test_customer_cannot_open_another_customer_notification_preview(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $otherCustomer = User::factory()->create(['role' => 'customer']);
        $order = Order::create([
            'user_id' => $otherCustomer->id,
            'reference' => '#AKS-9999',
            'title' => 'Other',
            'status' => 'ready_for_pickup',
            'payment_status' => 'paid',
            'total' => 12000,
        ]);

        $this->actingAs($customer)
            ->get(route('pesanan.notification', ['order' => $order]))
            ->assertNotFound();
    }

    public function test_customer_can_view_ready_for_pickup_order_details(): void
    {
        $customer = User::factory()->create([
            'name' => 'Fairuz Customer',
            'phone' => '0813-4567-8890',
            'role' => 'customer',
        ]);
        $order = Order::create([
            'user_id' => $customer->id,
            'reference' => '#AKS-2410',
            'title' => 'Amoxicillin',
            'details' => '2 strip · Ambil di apotek',
            'status' => 'ready_for_pickup',
            'total' => 35000,
            'verified_at' => now()->subMinutes(30),
            'payment_confirmed_at' => now()->subMinutes(20),
            'preparing_at' => now()->subMinutes(10),
            'ready_at' => now()->subMinutes(5),
            'pickup_deadline' => now()->addHours(5),
            'pickup_window_start' => now('Asia/Jakarta')->setTime(16, 0)->utc(),
            'pickup_window_end' => now('Asia/Jakarta')->setTime(18, 0)->utc(),
            'pickup_counter' => 'Kasir Resep',
        ]);

        $this->actingAs($customer)
            ->get(route('pesanan.show', ['order' => $order]))
            ->assertOk()
            ->assertSee('Siap diambil')
            ->assertSee('Obat Anda siap diambil')
            ->assertSee('<svg viewBox="0 0 24 24"', false)
            ->assertDontSee('>storefront<')
            ->assertSee('Kode Pengambilan')
            ->assertSee('Obat selesai disiapkan')
            ->assertSee('Siap diambil di apotek')
            ->assertSee('Silakan ambil obat di kasir resep')
            ->assertSee('Notifikasi WhatsApp telah dikirim ke 0813-4567-8890')
            ->assertSee('Detail Pengambilan')
            ->assertSee('Kasir Resep')
            ->assertSee('16.00')
            ->assertSee('18.00')
            ->assertSee('Buka Petunjuk Arah');
    }

    public function test_customer_can_view_pay_at_cashier_ready_for_pickup_details(): void
    {
        $customer = User::factory()->create([
            'name' => 'Fairuz Customer',
            'phone' => '0813-4567-8890',
            'role' => 'customer',
        ]);
        $order = Order::create([
            'user_id' => $customer->id,
            'reference' => '#AKS-2414',
            'title' => 'Amoxicillin',
            'details' => '2 strip · Ambil di apotek',
            'status' => 'ready_for_pickup',
            'payment_method' => 'bayar_di_kasir',
            'payment_status' => 'unpaid',
            'total' => 35000,
            'verified_at' => now()->subMinutes(30),
            'payment_confirmed_at' => now()->subMinutes(20),
            'preparing_at' => now()->subMinutes(10),
            'ready_at' => now()->subMinutes(5),
            'pickup_deadline' => now()->addHours(5),
            'pickup_window_start' => now('Asia/Jakarta')->setTime(16, 0)->utc(),
            'pickup_window_end' => now('Asia/Jakarta')->setTime(18, 0)->utc(),
            'pickup_counter' => 'Kasir Resep',
        ]);

        $this->actingAs($customer)
            ->get(route('pesanan.show', ['order' => $order]))
            ->assertOk()
            ->assertSee('Siap diambil · Bayar di kasir')
            ->assertSee('Obat siap diambil. Bayar di kasir.')
            ->assertSee('Tunjukkan kode pesanan dan bayar Rp 35.000 di kasir resep.')
            ->assertSee('Bayar di kasir dipilih')
            ->assertSee('Belum dibayar. Bayar Rp 35.000 saat mengambil obat.')
            ->assertSee('Bayar di kasir saat mengambil obat')
            ->assertSee('Petugas mencatat pembayaran dan serah terima.')
            ->assertSee('Bayar di kasir')
            ->assertSee('Rp 35.000');
    }

    public function test_customer_can_view_completed_order_details(): void
    {
        $customer = User::factory()->create([
            'name' => 'Fairuz Customer',
            'phone' => '0813-4567-8890',
            'role' => 'customer',
        ]);
        $order = Order::create([
            'user_id' => $customer->id,
            'reference' => '#AKS-2410',
            'title' => 'Amoxicillin',
            'status' => 'completed',
            'payment_method' => 'qris',
            'payment_status' => 'paid',
            'total' => 35000,
            'verified_at' => now()->subMinutes(30),
            'payment_confirmed_at' => now()->subMinutes(20),
            'preparing_at' => now()->subMinutes(10),
            'completed_at' => now()->subMinutes(5),
            'pharmacist_name' => 'Hendra Wijaya',
        ]);

        $this->actingAs($customer)
            ->get(route('pesanan.show', ['order' => $order]))
            ->assertOk()
            ->assertSee('Pesanan Selesai')
            ->assertSee('Obat Sudah Diterima — Terima Kasih!')
            ->assertSee('Fairuz Customer')
            ->assertSee('Pesan Lagi')
            ->assertSee('Unduh Struk (PDF)')
            ->assertSee('Riwayat Status Lengkap')
            ->assertSee('Pesanan selesai & diserahkan')
            ->assertSee('Ringkasan Pesanan')
            ->assertSee('Konsultasi Apoteker')
            ->assertSee('WhatsApp / Telegram: +62 811-2607-114');
    }

    public function test_customer_can_open_their_own_printable_receipt(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $order = Order::create([
            'user_id' => $customer->id,
            'reference' => '#AKS-2410',
            'title' => 'Amoxicillin',
            'status' => 'completed',
            'payment_status' => 'paid',
            'total' => 35000,
            'completed_at' => now(),
            'pharmacist_name' => 'Hendra Wijaya',
        ]);

        $this->actingAs($customer)
            ->get(route('pesanan.receipt', ['order' => $order]))
            ->assertOk()
            ->assertSee('Struk Pesanan')
            ->assertSee('Cetak / Simpan PDF')
            ->assertSee('#AKS-2410');
    }

    public function test_customer_cannot_open_another_customer_receipt(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $otherCustomer = User::factory()->create(['role' => 'customer']);
        $order = Order::create([
            'user_id' => $otherCustomer->id,
            'reference' => '#AKS-9999',
            'title' => 'Other',
            'status' => 'completed',
            'total' => 12000,
        ]);

        $this->actingAs($customer)
            ->get(route('pesanan.receipt', ['order' => $order]))
            ->assertNotFound();
    }

    public function test_customer_sees_empty_state_without_orders(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('pesanan.index'))
            ->assertOk()
            ->assertSee('Belum ada pesanan');
    }

    public function test_existing_pelanggan_role_can_access_orders_page(): void
    {
        $customer = User::factory()->create(['role' => 'pelanggan']);

        $this->actingAs($customer)
            ->get(route('pesanan.index'))
            ->assertOk();
    }
}
