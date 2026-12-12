<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_the_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Dashboard Penjualan');
        $response->assertSee('Rp 48.750.000');
        $response->assertSee(route('admin.dashboard.report', ['month' => '2026-12']));
        $response->assertSee('Aktivitas Terbaru');
        $response->assertSee('#AKS-2410');
        $response->assertSee(route('admin.orders'));
    }

    public function test_admin_can_filter_dashboard_data_by_month(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.dashboard', ['month' => '2026-11']));

        $response->assertOk();
        $response->assertSee('November 2026');
        $response->assertSee('Rp 42.300.000');
        $response->assertSee('Rp 55 jt');
        $response->assertSee('#AKS-2389');
        $response->assertDontSee('#AKS-2410');
    }

    public function test_dashboard_rejects_months_without_mock_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.dashboard', ['month' => '2026-09']));

        $response->assertNotFound();
    }

    public function test_admin_can_download_a_pdf_for_the_selected_month(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.dashboard.report', ['month' => '2026-11']));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $response->assertHeader('content-disposition', 'attachment; filename=laporan-penjualan-apotek-2026-11.pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_non_admin_cannot_open_the_dashboard(): void
    {
        $customer = User::factory()->create(['role' => 'pelanggan']);

        $response = $this->actingAs($customer)->get(route('admin.dashboard'));

        $response->assertForbidden();
    }

    public function test_non_admin_cannot_download_a_dashboard_report(): void
    {
        $customer = User::factory()->create(['role' => 'pelanggan']);

        $response = $this->actingAs($customer)->get(route('admin.dashboard.report'));

        $response->assertForbidden();
    }
}
