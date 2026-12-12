<?php

namespace App\Services\Admin;

class DashboardReportData
{
    /**
     * @return array<string, mixed>
     */
    public function forMonth(mixed $month = null): array
    {
        $data = require resource_path('data/admin/dashboard.php');
        $month ??= $data['defaultMonth'];

        abort_unless(is_string($month) && array_key_exists($month, $data['periods']), 404);

        $period = $data['periods'][$month];
        $availableMonths = [];

        foreach ($data['periods'] as $key => $availablePeriod) {
            $availableMonths[$key] = $availablePeriod['label'];
        }

        return [
            'selectedMonth' => $month,
            'selectedMonthLabel' => $period['label'],
            'availableMonths' => $availableMonths,
            'verificationCount' => $period['verificationCount'],
            'activeAdminNav' => 'dashboard',
            'summaryCards' => [
                [
                    'label' => $month === $data['defaultMonth']
                        ? 'Pesanan Masuk Hari Ini'
                        : 'Pesanan Masuk ' . $period['label'],
                    'value' => (string) $period['orderCount'],
                    'badge' => $period['orderChange'],
                    'tone' => 'success',
                    'icon' => 'bag',
                ],
                [
                    'label' => 'Perlu Verifikasi Resep',
                    'value' => (string) $period['verificationCount'],
                    'badge' => 'Butuh Tindakan',
                    'tone' => 'warning',
                    'icon' => 'clipboard',
                ],
                [
                    'label' => 'Status Sinkronisasi Stok',
                    'value' => $period['syncStatus'],
                    'detail' => number_format($period['skuCount'], 0, ',', '.') . ' SKU',
                    'tone' => 'success',
                    'icon' => 'refresh',
                ],
                [
                    'label' => $month === $data['defaultMonth']
                        ? 'Total Penjualan Bulan Ini'
                        : 'Total Penjualan ' . $period['label'],
                    'value' => 'Rp ' . number_format($period['revenue'], 0, ',', '.'),
                    'tone' => 'success',
                    'icon' => 'chart',
                ],
            ],
            'salesTrend' => $period['salesTrend'],
            'recentActivities' => $period['recentActivities'],
            'metrics' => [
                'orderCount' => $period['orderCount'],
                'verificationCount' => $period['verificationCount'],
                'syncStatus' => $period['syncStatus'],
                'skuCount' => $period['skuCount'],
                'revenue' => $period['revenue'],
            ],
        ];
    }
}
