<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Services\Admin\DashboardReportData;
use App\Services\Admin\OrderReportData;
use Database\Seeders\PharmacyDomainSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminOrderReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PharmacyDomainSeeder::class);
    }

    public function test_admin_can_open_the_default_order_report_with_metrics_and_pagination(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.order-reports'));

        $response->assertOk();
        $response->assertSee('Laporan Pesanan &amp; Rekap Transaksi', false);
        $response->assertSee('Daftar Rekap Pesanan');
        $response->assertSee('Total Pesanan Periode');
        $response->assertSee('Pesanan Selesai');
        $response->assertSee('Dalam Proses / Verifikasi');
        $response->assertSee('Rp 61.500');
        $response->assertSee('#AKS-202612-0007');
        $response->assertSee('Siti Rahmawati');
        $response->assertSee('Verifikasi');
        $response->assertSee(route('admin.order-reports', [
            'month' => '12',
            'year' => '2026',
            'status' => 'all',
            'search' => '',
            'page' => 2,
        ]));
        $response->assertSee('Laporan Pesanan');
        $response->assertSee('aria-current="page"', false);
        $response->assertDontSee('dari bulan lalu');
        $response->assertDontSee('Design System UI');
        $response->assertSee('<a class="admin-nav-item is-active" href="'.route('admin.order-reports').'"', false);
    }

    public function test_design_system_documentation_route_is_removed(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get('/admin/design-system')
            ->assertNotFound();
    }

    public function test_report_filters_period_status_and_search_together(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.order-reports', [
            'month' => '12',
            'year' => '2026',
            'status' => 'cancelled',
            'search' => 'Agus',
        ]));

        $response->assertOk();
        $response->assertSee('option value="12" selected', false);
        $response->assertSee('option value="2026" selected', false);
        $response->assertSee('option value="cancelled" selected', false);
        $response->assertSee('#AKS-202612-0006');
        $response->assertSee('Agus Setiawan');
        $response->assertSee('Rp 16.500');
        $response->assertSee('Total Periode');
        $response->assertDontSee('#AKS-202612-0007');
        $response->assertDontSee('dari bulan lalu');
    }

    public function test_admin_can_change_report_period_and_view_matching_dashboard_revenue(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.order-reports', [
            'month' => '11',
            'year' => '2026',
        ]));

        $response->assertOk();
        $response->assertSee('November 2026');
        $response->assertSee('Rp 0');
        $response->assertSee('option value="11" selected', false);
        $response->assertDontSee('#AKS-202612-0007');
        $response->assertDontSee('dari bulan lalu');
    }

    public function test_report_period_revenue_matches_dashboard_and_non_default_period_is_deterministic(): void
    {
        $reportData = app(OrderReportData::class);
        $first = $reportData->forPeriod('11', '2026');
        $second = $reportData->forPeriod('11', '2026');
        $earliest = $reportData->forPeriod('01', '1999');

        $this->assertSame('2026-11', $first['selectedPeriod']);
        $this->assertSame(0, $first['metrics']['revenue']);
        $this->assertNull($first['metrics']['comparisonLabel']);
        $this->assertSame($first['orders']->getCollection()->all(), $second['orders']->getCollection()->all());
        $this->assertSame($first['metrics'], $second['metrics']);
        $this->assertCount(0, $first['orders']);
        $this->assertSame(6, $first['perPage']);
        $this->assertSame('1999-01', $earliest['selectedPeriod']);
        $this->assertSame(1999, $earliest['availableYears'][count($earliest['availableYears']) - 1]);
    }

    public function test_report_generates_reference_period_counts_and_revenue_deterministically(): void
    {
        $reportData = app(OrderReportData::class);
        $first = $reportData->forPeriod('12', '2026');
        $second = $reportData->forPeriod('12', '2026');
        $dashboard = app(DashboardReportData::class)->forPeriod('12', '2026');

        $firstOrders = $first['orders']->getCollection()->all();
        $secondOrders = $second['orders']->getCollection()->all();
        $downloadOrders = $reportData->forDownload('12', '2026')['orders'];
        $this->assertCount(7, $downloadOrders);
        $this->assertSame($firstOrders, $secondOrders);
        $this->assertSame(7, $first['metrics']['orderCount']);
        $this->assertSame(1, $first['metrics']['completedCount']);
        $this->assertSame(4, $first['metrics']['inProgressCount']);
        $this->assertSame(1, $first['metrics']['cancelledCount']);
        $this->assertSame(61_500, $first['metrics']['revenue']);
        $this->assertNull($first['metrics']['comparisonLabel']);
        $this->assertSame(
            Order::where('payment_status', 'paid')
                ->where('status', '!=', Order::STATUS_CANCELLED)
                ->sum('total_amount'),
            $first['metrics']['revenue']
        );
        $this->assertSame(7, $first['statusCounts']['all']);
        $this->assertSame(2, $first['statusCounts']['verification']);
        $this->assertSame(1, $first['statusCounts']['awaiting_payment']);
        $this->assertSame($dashboard['metrics']['orderCount'], $first['metrics']['orderCount']);
        $this->assertSame($dashboard['metrics']['revenue'], $first['metrics']['revenue']);
    }

    public function test_orders_waiting_for_payment_are_not_in_the_processing_report_filter(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.order-reports', [
                'month' => '12',
                'year' => '2026',
                'status' => 'processing',
            ]))
            ->assertOk()
            ->assertSee('#AKS-202612-0004')
            ->assertSee('#AKS-202612-0007')
            ->assertDontSee('#AKS-202612-0001');

        $waitingPayment = app(OrderReportData::class)->forDownload('12', '2026', 'awaiting_payment');
        $this->assertCount(1, $waitingPayment['orders']);
        $this->assertSame('AKS-202612-0001', $waitingPayment['orders'][0]['id']);
        $this->assertSame('awaiting_payment', $waitingPayment['orders'][0]['status']);
        $this->assertSame('Menunggu Pembayaran', $waitingPayment['selectedStatusLabel']);
    }

    public function test_order_report_rejects_years_outside_the_design_filter_range(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $tooEarly = $this->actingAs($admin)->get(route('admin.order-reports', ['month' => '12', 'year' => '1998']));
        $tooEarly->assertNotFound();

        $tooLate = $this->actingAs($admin)->get(route('admin.order-reports', ['month' => '12', 'year' => '2027']));
        $tooLate->assertNotFound();
    }

    public function test_admin_can_download_an_a4_order_report_pdf_for_the_selected_filters(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.order-reports.pdf', [
            'month' => '12',
            'year' => '2026',
            'status' => 'cancelled',
            'search' => 'Agus',
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $response->assertHeader('content-disposition', 'attachment; filename=laporan-pesanan-apotek-2026-12.pdf');
        $pdf = $response->getContent();
        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertStringContainsString('841.89', $pdf);
    }

    public function test_pdf_summary_metrics_have_four_equal_columns_and_all_labels(): void
    {
        $report = app(OrderReportData::class)->forDownload('12', '2026');
        $html = view('admin.order-reports.pdf', $report)->render();

        foreach ([
            'Total Pesanan Periode',
            'Pesanan Selesai',
            'Dalam Proses / Verifikasi',
            'Total Pendapatan',
        ] as $label) {
            $this->assertStringContainsString($label, $html);
        }

        $this->assertSame(4, substr_count($html, '<col style="width: 25%">'));
        $this->assertSame(4, substr_count($html, 'class="metric-value"'));
    }

    public function test_non_admin_cannot_open_or_download_order_reports(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $page = $this->actingAs($customer)->get(route('admin.order-reports'));
        $page->assertForbidden();

        $pdf = $this->actingAs($customer)->get(route('admin.order-reports.pdf'));
        $pdf->assertForbidden();
    }
}
