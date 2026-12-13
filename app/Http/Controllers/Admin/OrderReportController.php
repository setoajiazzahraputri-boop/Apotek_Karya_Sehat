<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\OrderReportData;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class OrderReportController extends Controller
{
    public function index(Request $request, OrderReportData $reportData): View
    {
        abort_unless($request->user()?->role === 'admin', 403);

        $report = $reportData->forPeriod(
            $request->query('month'),
            $request->query('year'),
            $request->query('status', 'all'),
            $request->query('search', ''),
            $request->query('page', 1)
        );

        return view('admin.order-reports.index', $report);
    }

    public function download(Request $request, OrderReportData $reportData): Response
    {
        abort_unless($request->user()?->role === 'admin', 403);

        $report = $reportData->forDownload(
            $request->query('month'),
            $request->query('year'),
            $request->query('status', 'all'),
            $request->query('search', '')
        );
        $filename = 'laporan-pesanan-apotek-'.$report['selectedPeriod'].'.pdf';

        return Pdf::loadView('admin.order-reports.pdf', $report)
            ->setPaper('a4', 'portrait')
            ->download($filename);
    }
}
