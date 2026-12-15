<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Services\Admin\DashboardReportData;
use Database\Seeders\PharmacyDomainSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PharmacyDomainSeeder::class);
    }

    public function test_admin_can_open_the_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Dashboard Penjualan');
        $response->assertSee('Rp 61.500');
        $response->assertSee('Bulan');
        $response->assertSee('Tahun');
        $response->assertSee('Januari');
        $response->assertSee('1999');
        $response->assertSee(route('admin.dashboard.report', ['month' => '12', 'year' => '2026']));
        $response->assertSee('Aktivitas Terbaru');
        $response->assertSee('#AKS-202612-0007');
        $response->assertSee('<strong class="activity-order-id">#AKS-202612-0007</strong>', false);
        $response->assertSee(route('admin.orders'));
    }

    public function test_admin_can_filter_dashboard_data_by_month(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.dashboard', ['month' => '11', 'year' => '2026']));

        $response->assertOk();
        $response->assertSee('November 2026');
        $response->assertSee('Rp 0');
        $response->assertSee('option value="11" selected', false);
        $response->assertSee('option value="2026" selected', false);
        $response->assertDontSee('#AKS-202612-0007');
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
        $this->assertSame(61_500, $defaultPeriod['metrics']['revenue']);
        $this->assertSame($defaultPeriod['metrics']['revenue'], $defaultTrend['total']);
        $this->assertSame($defaultPeriod['metrics']['revenue'], $defaultTrend['free'] + $defaultTrend['prescription']);

        $lastSupportedPeriod = $reportData->forPeriod('12', '2026');
        $this->assertSame('2026-12', $lastSupportedPeriod['selectedPeriod']);
    }

    public function test_chart_uses_full_rupiah_below_one_million_and_omits_zero_value_tooltips(): void
    {
        $report = app(DashboardReportData::class)->forPeriod('12', '2026');
        $selectedPoint = $report['salesTrend'][count($report['salesTrend']) - 1];
        $chart = view('admin.components.sales-chart', [
            'salesTrend' => $report['salesTrend'],
            'selectedMonthLabel' => $report['selectedMonthLabel'],
        ])->render();

        $this->assertSame('Rp 61.500', $selectedPoint['freeDisplay']);
        $this->assertSame('Rp 0', $selectedPoint['prescriptionDisplay']);
        $this->assertSame(1, substr_count($chart, 'class="chart-tooltip"'));
        $this->assertStringContainsString('Obat Bebas: <b>Rp 61.500</b>', $chart);
        $this->assertStringNotContainsString('Obat Resep: <b>Rp 0</b>', $chart);
    }

    public function test_dashboard_report_pdf_uses_current_database_revenue_for_the_selected_period(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $order = Order::where('code', 'AKS-202612-0007')->firstOrFail();
        $order->items()->firstOrFail()->update(['subtotal' => 1_250_000]);
        $order->update(['total_amount' => 1_250_000]);

        $report = app(DashboardReportData::class)->forPeriod('12', '2026');
        $html = view('admin.reports.monthly', $report)->render();
        $response = $this->actingAs($admin)->get(route('admin.dashboard.report', [
            'month' => '12',
            'year' => '2026',
        ]));

        $this->assertSame(1_299_500, $report['metrics']['revenue']);
        $this->assertStringContainsString('Periode: Desember 2026', $html);
        $this->assertStringContainsString('Rp 1.299.500', $html);
        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $response->assertHeader('content-disposition', 'attachment; filename=laporan-penjualan-apotek-2026-12.pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_chart_uses_million_scale_for_values_at_or_above_one_million(): void
    {
        $order = Order::where('code', 'AKS-202612-0007')->firstOrFail();
        $order->items()->firstOrFail()->update(['subtotal' => 1_250_000]);

        $report = app(DashboardReportData::class)->forPeriod('12', '2026');
        $selectedPoint = $report['salesTrend'][count($report['salesTrend']) - 1];

        $this->assertSame('Rp 1,3 jt', $selectedPoint['freeDisplay']);
    }

    public function test_dashboard_rejects_months_and_years_outside_supported_range(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.dashboard', ['month' => '13', 'year' => '2026']));

        $response->assertNotFound();

        $response = $this->actingAs($admin)->get(route('admin.dashboard', ['month' => '12', 'year' => '2031']));

        $response->assertNotFound();

        $response = $this->actingAs($admin)->get(route('admin.dashboard', ['month' => '12', 'year' => '2027']));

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
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $response = $this->actingAs($customer)->get(route('admin.dashboard'));

        $response->assertForbidden();
    }

    public function test_admin_can_open_the_medicine_inventory_and_pharmacy_profile_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.medicine-profile'));

        $response->assertOk();
        $response->assertSee('Kelola Data Obat & Profil Apotek');
        $response->assertSee('Daftar Inventaris Obat');
        $response->assertSee('Paracetamol 500 mg');
        $response->assertSee('Amoxicillin 500 mg');
        $response->assertSee('Ibuprofen 400 mg');
        $response->assertSee('Pengaturan Informasi Profil Apotek');
        $response->assertSee('Nomor WhatsApp Farmasi');
        $response->assertSee('id="pharmacy-profile"', false);
        $response->assertSee('id="pharmacy-profile-form"', false);
        $response->assertSee('Simpan Perubahan Profil');
        $response->assertSee('id="profile-feedback"', false);
        $response->assertSee('id="medicine-feedback"', false);
        $response->assertSee(route('admin.medicine-profile').'#medicine-inventory');
        $response->assertSee(route('admin.medicine-profile').'#pharmacy-profile');
        $response->assertSee('inventory-nav-active');
    }

    public function test_non_admin_cannot_open_the_medicine_inventory_and_pharmacy_profile_page(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $response = $this->actingAs($customer)->get(route('admin.medicine-profile'));

        $response->assertForbidden();
    }

    public function test_non_admin_cannot_download_a_dashboard_report(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $response = $this->actingAs($customer)->get(route('admin.dashboard.report'));

        $response->assertForbidden();
    }
}
