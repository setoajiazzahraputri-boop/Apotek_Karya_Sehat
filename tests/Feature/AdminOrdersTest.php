<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminOrdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_orders_and_the_default_prescription_review(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.orders'));

        $response->assertOk();
        $response->assertSee('Daftar Pesanan Masuk & Verifikasi Resep');
        $response->assertSee('#AKS-2410');
        $response->assertSee('Pemeriksaan Resep Dokter — #AKS-2410');
        $response->assertSee('Ada Foto Resep');
        $response->assertSee('orders-nav-active');
    }

    public function test_selecting_an_order_updates_the_review_panel(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.orders', ['order' => 'AKS-2409']));

        $response->assertOk();
        $response->assertSee('Pemeriksaan Resep Dokter — #AKS-2409');
        $response->assertSee('Azzahra Asmarani');
        $response->assertSee('1x Azithromycin 500 mg');
    }

    public function test_selecting_an_over_the_counter_order_shows_that_no_prescription_is_needed(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.orders', ['order' => 'AKS-2408']));

        $response->assertOk();
        $response->assertSee('tidak memerlukan verifikasi resep');
        $response->assertSee('Dewi Lestari');
    }

    public function test_non_admin_cannot_access_orders_and_invalid_order_ids_are_not_found(): void
    {
        $customer = User::factory()->create(['role' => 'pelanggan']);
        $this->actingAs($customer)->get(route('admin.orders'))->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.orders', ['order' => 'AKS-9999']))->assertNotFound();
    }
}
