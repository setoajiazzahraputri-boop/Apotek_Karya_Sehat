<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\DashboardReportData;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardReportData $dashboardData): View
    {
        abort_unless($request->user()?->role === 'admin', 403);

        return view('admin.dashboard', $dashboardData->forPeriod(
            $request->query('month'),
            $request->query('year')
        ));
    }
}
