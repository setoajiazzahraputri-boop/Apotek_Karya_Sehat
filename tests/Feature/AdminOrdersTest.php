<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PharmacyDomainSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminOrdersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PharmacyDomainSeeder::class);
    }

    public function test_admin_can_view_orders_and_the_default_prescription_review(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.orders'));

        $response->assertOk();
        $response->assertSee('Daftar Pesanan Masuk & Verifikasi Resep');
        $response->assertSee('#AKS-202612-0002');
        $response->assertSee('Pemeriksaan Resep Dokter — #AKS-202612-0002');
        $response->assertSee('resep-budi.svg');
        $response->assertSee('Batalkan Pesanan');
        $response->assertSee(route('admin.orders.cancel', 'AKS-202612-0002'));
        $response->assertSee('orders-nav-active');
    }

    public function test_selecting_an_order_updates_the_review_panel(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.orders', ['order' => 'AKS-202612-0003']));

        $response->assertOk();
        $response->assertSee('Pemeriksaan Resep Dokter — #AKS-202612-0003');
        $response->assertSee('Nadia Permata');
        $response->assertSee('1x Azithromycin 500 mg');
    }

    public function test_selecting_an_over_the_counter_order_shows_that_no_prescription_is_needed(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.orders', ['order' => 'AKS-202612-0004']));

        $response->assertOk();
        $response->assertSee('tidak memerlukan verifikasi resep');
        $response->assertSee('Fairuz Nur Afif Edy Putra');
    }

    public function test_non_admin_cannot_access_orders_and_invalid_order_ids_are_not_found(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $this->actingAs($customer)->get(route('admin.orders'))->assertForbidden();
        $this->post(route('admin.orders.cancel', 'AKS-202612-0002'))->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.orders', ['order' => 'AKS-9999']))->assertNotFound();
    }

    public function test_cancelled_order_no_longer_offers_prescription_review_actions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->post(route('admin.orders.cancel', 'AKS-202612-0002'))
            ->assertRedirect();

        $response = $this->get(route('admin.orders', ['order' => 'AKS-202612-0002']));

        $response->assertOk();
        $response->assertSee('Pesanan Dibatalkan');
        $response->assertDontSee('Periksa Resep');
        $response->assertDontSee('Setujui Resep');
        $response->assertDontSee('Minta Unggah Ulang');
    }
}
