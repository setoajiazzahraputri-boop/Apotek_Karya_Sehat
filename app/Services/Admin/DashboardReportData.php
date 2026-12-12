<?php

namespace App\Services\Admin;

use DateTimeImmutable;

class DashboardReportData
{
    private const MONTH_NAMES = [
        'Januari',
        'Februari',
        'Maret',
        'April',
        'Mei',
        'Juni',
        'Juli',
        'Agustus',
        'September',
        'Oktober',
        'November',
        'Desember',
    ];

    private const MONTH_ABBREVIATIONS = [
        'Jan',
        'Feb',
        'Mar',
        'Apr',
        'Mei',
        'Jun',
        'Jul',
        'Agu',
        'Sep',
        'Okt',
        'Nov',
        'Des',
    ];

    /**
     * @return array<string, mixed>
     */
    public function forPeriod(mixed $month = null, mixed $year = null): array
    {
        $mock = require resource_path('data/admin/dashboard.php');
        [$monthNumber, $yearNumber] = $this->parsePeriod($month, $year, $mock['defaultMonth']);
        $selectedMonth = sprintf('%02d', $monthNumber);
        $selectedPeriod = sprintf('%04d-%02d', $yearNumber, $monthNumber);
        $selectedMonthLabel = self::MONTH_NAMES[$monthNumber - 1].' '.$yearNumber;
        $overrides = $mock['periodOverrides'];
        $periodOverrides = $overrides[$selectedPeriod] ?? [];
        $periodData = array_merge($this->generatedMetrics($selectedPeriod), $periodOverrides);
        $salesTrend = $this->salesTrend($selectedPeriod, (int) $periodData['revenue'], $overrides);
        $recentActivities = $periodData['recentActivities'] ?? $this->generatedActivities($selectedPeriod);
        $availableMonths = [];

        foreach (self::MONTH_NAMES as $index => $monthName) {
            $availableMonths[sprintf('%02d', $index + 1)] = $monthName;
        }

        $availableYears = range(2026, 1999);
        if ($yearNumber > 2026) {
            $availableYears[] = $yearNumber;
            rsort($availableYears);
        }

        return [
            'selectedMonth' => $selectedMonth,
            'selectedYear' => $yearNumber,
            'selectedPeriod' => $selectedPeriod,
            'selectedMonthLabel' => $selectedMonthLabel,
            'availableMonths' => $availableMonths,
            'availableYears' => $availableYears,
            'verificationCount' => $periodData['verificationCount'],
            'activeAdminNav' => 'dashboard',
            'summaryCards' => [
                [
                    'label' => $selectedPeriod === $mock['defaultMonth']
                        ? 'Pesanan Masuk Hari Ini'
                        : 'Pesanan Masuk '.$selectedMonthLabel,
                    'value' => (string) $periodData['orderCount'],
                    'badge' => $periodData['orderChange'],
                    'tone' => 'success',
                    'icon' => 'bag',
                ],
                [
                    'label' => 'Perlu Verifikasi Resep',
                    'value' => (string) $periodData['verificationCount'],
                    'badge' => 'Butuh Tindakan',
                    'tone' => 'warning',
                    'icon' => 'clipboard',
                ],
                [
                    'label' => 'Status Sinkronisasi Stok',
                    'value' => $periodData['syncStatus'],
                    'detail' => number_format($periodData['skuCount'], 0, ',', '.').' SKU',
                    'tone' => 'success',
                    'icon' => 'refresh',
                ],
                [
                    'label' => $selectedPeriod === $mock['defaultMonth']
                        ? 'Total Penjualan Bulan Ini'
                        : 'Total Penjualan '.$selectedMonthLabel,
                    'value' => 'Rp '.number_format($periodData['revenue'], 0, ',', '.'),
                    'tone' => 'success',
                    'icon' => 'chart',
                ],
            ],
            'salesTrend' => $salesTrend,
            'recentActivities' => $recentActivities,
            'metrics' => [
                'orderCount' => $periodData['orderCount'],
                'verificationCount' => $periodData['verificationCount'],
                'syncStatus' => $periodData['syncStatus'],
                'skuCount' => $periodData['skuCount'],
                'revenue' => $periodData['revenue'],
            ],
        ];
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function parsePeriod(mixed $month, mixed $year, string $defaultPeriod): array
    {
        if ($month === null && $year === null) {
            [$defaultYear, $defaultMonth] = array_map('intval', explode('-', $defaultPeriod));

            return [$defaultMonth, $defaultYear];
        }

        if ($year === null && is_string($month) && preg_match('/^(\d{4})-(\d{2})$/', $month, $matches)) {
            $year = $matches[1];
            $month = $matches[2];
        }

        $month ??= '12';
        $year ??= '2026';

        abort_unless(
            (is_string($month) || is_int($month))
            && ctype_digit((string) $month)
            && (is_string($year) || is_int($year))
            && ctype_digit((string) $year),
            404
        );

        $monthNumber = (int) $month;
        $yearNumber = (int) $year;

        abort_unless($monthNumber >= 1 && $monthNumber <= 12 && $yearNumber >= 1999 && $yearNumber <= 2030, 404);

        return [$monthNumber, $yearNumber];
    }

    /**
     * @return array{orderCount: int, orderChange: string, verificationCount: int, syncStatus: string, skuCount: int, revenue: int}
     */
    private function generatedMetrics(string $period): array
    {
        $seed = $this->seed($period);
        $change = ($seed % 19) - 4;

        return [
            'orderCount' => 18 + ($seed % 28),
            'orderChange' => ($change > 0 ? '+' : '').$change.'%',
            'verificationCount' => 1 + ($seed % 7),
            'syncStatus' => 'Tersinkron',
            'skuCount' => 1180 + ($seed % 71),
            'revenue' => $this->generatedRevenue($period),
        ];
    }

    /**
     * @param  array<string, array<string, mixed>>  $overrides
     * @return list<array<string, int|float|string|bool>>
     */
    private function salesTrend(string $selectedPeriod, int $selectedRevenue, array $overrides): array
    {
        [$year, $month] = array_map('intval', explode('-', $selectedPeriod));
        $selectedDate = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
        $periods = [];

        for ($offset = 5; $offset >= 0; $offset--) {
            $date = $selectedDate->modify('-'.$offset.' months');
            $dateYear = (int) $date->format('Y');
            if ($dateYear < 1999) {
                continue;
            }

            $period = $date->format('Y-m');
            $revenue = $period === $selectedPeriod
                ? $selectedRevenue
                : (int) ($overrides[$period]['revenue'] ?? $this->generatedRevenue($period));
            $seed = $this->seed($period);
            $freeShare = 55 + ($seed % 16);
            $free = intdiv($revenue * $freeShare, 100000) * 1000;

            $periods[] = [
                'period' => $period,
                'month' => self::MONTH_ABBREVIATIONS[(int) $date->format('n') - 1],
                'label' => self::MONTH_NAMES[(int) $date->format('n') - 1].' '.$dateYear,
                'year' => $dateYear,
                'free' => $free,
                'prescription' => $revenue - $free,
                'total' => $revenue,
                'isSelected' => $period === $selectedPeriod,
            ];
        }

        $maximum = max(array_map(
            static fn (array $point): int => max($point['free'], $point['prescription']),
            $periods
        ));

        foreach ($periods as &$point) {
            $point['freeHeight'] = round($point['free'] / $maximum * 100, 1);
            $point['prescriptionHeight'] = round($point['prescription'] / $maximum * 100, 1);
            $point['freeDisplay'] = $this->formatMillions($point['free']);
            $point['prescriptionDisplay'] = $this->formatMillions($point['prescription']);
        }
        unset($point);

        return $periods;
    }

    /**
     * @return list<array<string, string>>
     */
    private function generatedActivities(string $period): array
    {
        [$year, $month] = array_map('intval', explode('-', $period));
        $seed = $this->seed($period);
        $customers = ['Rina Kartika', 'Dimas Pratama', 'Nadia Putri', 'Agus Setiawan', 'Maya Safitri'];
        $medicines = [
            'Vitamin C 1000 mg',
            'Paracetamol 500 mg',
            'Amoxicillin 500 mg (Resep)',
            'Sirup Batuk Herbal',
            'Azithromycin 500 mg (Resep)',
        ];
        $statuses = [
            ['Dibayar', 'success'],
            ['Diproses', 'info'],
            ['Verifikasi', 'warning'],
        ];
        $amounts = [12000, 37500, 48000, 58000, 64000];
        $day = (new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month)))
            ->modify('last day of this month')
            ->format('d');
        $lastOrderId = 1000 + (($year - 1999) * 12 + $month) * 3;
        $activities = [];

        for ($index = 0; $index < 3; $index++) {
            $customerIndex = ($seed + $index) % count($customers);
            $medicineIndex = ($seed + $index * 2) % count($medicines);
            [$status, $tone] = $statuses[($seed + $index) % count($statuses)];
            $amount = $amounts[($seed + $index) % count($amounts)];
            $hour = 20 - $index;
            $minute = ($seed + $index * 11) % 60;

            $activities[] = [
                'id' => '#AKS-'.($lastOrderId - $index),
                'customer' => $customers[$customerIndex],
                'item' => $medicines[$medicineIndex],
                'amount' => 'Rp '.number_format($amount, 0, ',', '.'),
                'status' => $status,
                'tone' => $tone,
                'date' => sprintf('%02d %s %04d, %02d.%02d', $day, self::MONTH_ABBREVIATIONS[$month - 1], $year, $hour, $minute),
            ];
        }

        return $activities;
    }

    private function generatedRevenue(string $period): int
    {
        [$year, $month] = array_map('intval', explode('-', $period));
        $yearBaseline = 5_000_000 + ($year - 1999) * 1_450_000;
        $monthlyVariation = ($this->seed($period) % 7001) * 1000;
        $seasonalVariation = ($month * 379 % 1200) * 1000;

        return $yearBaseline + $monthlyVariation + $seasonalVariation;
    }

    private function seed(string $value): int
    {
        return (int) sprintf('%u', crc32($value));
    }

    private function formatMillions(int $amount): string
    {
        $formatted = number_format($amount / 1_000_000, 1, ',', '.');

        return preg_replace('/,0$/', '', $formatted) ?? $formatted;
    }
}
