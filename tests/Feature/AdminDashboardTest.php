<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Admin\DashboardReportData;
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
        $response->assertSee('Bulan');
        $response->assertSee('Tahun');
        $response->assertSee('Januari');
        $response->assertSee('1999');
        $response->assertSee(route('admin.dashboard.report', ['month' => '12', 'year' => '2026']));
        $response->assertSee('Aktivitas Terbaru');
        $response->assertSee('#AKS-2410');
        $response->assertSee(route('admin.orders'));
    }

    public function test_admin_can_filter_dashboard_data_by_month(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.dashboard', ['month' => '11', 'year' => '2026']));

        $response->assertOk();
        $response->assertSee('November 2026');
        $response->assertSee('Rp 42.300.000');
        $response->assertSee('option value="11" selected', false);
        $response->assertSee('option value="2026" selected', false);
        $response->assertSee('#AKS-2389');
        $response->assertDontSee('#AKS-2410');
    }

    public function test_dashboard_generates_deterministic_and_consistent_data_from_1999(): void
    {
        $reportData = app(DashboardReportData::class);
        $first = $reportData->forPeriod('01', '1999');
        $second = $reportData->forPeriod('01', '1999');
        $selectedTrend = $first['salesTrend'][count($first['salesTrend']) - 1];

        $this->assertSame($first, $second);
        $this->assertSame('1999-01', $first['selectedPeriod']);
        $this->assertSame('Januari 1999', $first['selectedMonthLabel']);
        $this->assertSame(1, count($first['salesTrend']));
        $this->assertSame($first['metrics']['revenue'], $selectedTrend['total']);
        $this->assertSame($first['metrics']['revenue'], $selectedTrend['free'] + $selectedTrend['prescription']);

        $defaultPeriod = $reportData->forPeriod('12', '2026');
        $defaultTrend = $defaultPeriod['salesTrend'][count($defaultPeriod['salesTrend']) - 1];
        $this->assertSame(48_750_000, $defaultPeriod['metrics']['revenue']);
        $this->assertSame($defaultPeriod['metrics']['revenue'], $defaultTrend['total']);
        $this->assertSame($defaultPeriod['metrics']['revenue'], $defaultTrend['free'] + $defaultTrend['prescription']);

        $future = $reportData->forPeriod('12', '2030');
        $this->assertSame('2030-12', $future['selectedPeriod']);
        $this->assertSame($future['metrics']['revenue'], $future['salesTrend'][count($future['salesTrend']) - 1]['total']);
    }

    public function test_dashboard_rejects_months_and_years_outside_supported_range(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.dashboard', ['month' => '13', 'year' => '2026']));

        $response->assertNotFound();

        $response = $this->actingAs($admin)->get(route('admin.dashboard', ['month' => '12', 'year' => '2031']));

        $response->assertNotFound();
    }

    public function test_admin_can_download_a_pdf_for_the_selected_month(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.dashboard.report', ['month' => '2026-11']));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $response->assertHeader('content-disposition', 'attachment; filename=laporan-penjualan-apotek-2026-11.pdf');
        $pdf = $response->getContent();
        $this->assertStringStartsWith('%PDF-', $pdf);
        preg_match_all('/\/Type\s*\/Page\b/', $pdf, $pages);
        $this->assertCount(1, $pages[0]);
    }

    public function test_admin_can_download_a_pdf_for_an_early_supported_period(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.dashboard.report', ['month' => '01', 'year' => '1999']));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $response->assertHeader('content-disposition', 'attachment; filename=laporan-penjualan-apotek-1999-01.pdf');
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
