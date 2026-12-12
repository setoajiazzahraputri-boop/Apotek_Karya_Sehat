<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\DashboardReportData;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DashboardReportController extends Controller
{
    public function download(Request $request, DashboardReportData $dashboardData): Response
    {
        abort_unless($request->user()?->role === 'admin', 403);

        $report = $dashboardData->forPeriod(
            $request->query('month'),
            $request->query('year')
        );
        $filename = 'laporan-penjualan-apotek-'.$report['selectedPeriod'].'.pdf';

        return Pdf::loadView('admin.reports.monthly', $report)
            ->setPaper('a4', 'portrait')
            ->download($filename);
    }
}
