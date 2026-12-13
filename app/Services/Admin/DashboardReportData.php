<?php

namespace App\Services\Admin;

use App\Models\Medicine;
use App\Models\Order;
use Carbon\CarbonImmutable;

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
        [$monthNumber, $yearNumber] = $this->parsePeriod($month, $year);
        $periodStart = CarbonImmutable::create($yearNumber, $monthNumber, 1)->startOfDay();
        $periodEnd = $periodStart->endOfMonth();
        $selectedMonth = sprintf('%02d', $monthNumber);
        $selectedPeriod = sprintf('%04d-%02d', $yearNumber, $monthNumber);
        $selectedMonthLabel = self::MONTH_NAMES[$monthNumber - 1].' '.$yearNumber;
        $periodOrders = Order::query()
            ->with('items')
            ->whereBetween('placed_at', [$periodStart, $periodEnd])
            ->orderByDesc('placed_at')
            ->get();
        $paidOrders = $periodOrders->filter(
            static fn (Order $order): bool => $order->payment_status === 'paid'
                && $order->status !== Order::STATUS_CANCELLED
        );
        $revenue = (int) $paidOrders->sum('total_amount');
        $verificationCount = $periodOrders->filter(
            static fn (Order $order): bool => in_array(
                $order->prescription_status,
                ['pending', 'resubmission_requested'],
                true
            ) && ! in_array($order->status, [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED], true)
        )->count();
        $previousPeriodOrders = Order::query()
            ->whereBetween('placed_at', [$periodStart->subMonth()->startOfMonth(), $periodStart->subMonth()->endOfMonth()])
            ->count();
        $orderChange = $previousPeriodOrders === 0
            ? ($periodOrders->isEmpty() ? '0%' : 'Baru')
            : sprintf(
                '%+d%%',
                (int) round(($periodOrders->count() - $previousPeriodOrders) / $previousPeriodOrders * 100)
            );
        $availableMonths = [];

        foreach (self::MONTH_NAMES as $index => $monthName) {
            $availableMonths[sprintf('%02d', $index + 1)] = $monthName;
        }

        $availableYears = range(2026, 1999);

        return [
            'selectedMonth' => $selectedMonth,
            'selectedYear' => $yearNumber,
            'selectedPeriod' => $selectedPeriod,
            'selectedMonthLabel' => $selectedMonthLabel,
            'availableMonths' => $availableMonths,
            'availableYears' => $availableYears,
            'verificationCount' => $verificationCount,
            'activeAdminNav' => 'dashboard',
            'summaryCards' => [
                [
                    'label' => $selectedPeriod === CarbonImmutable::now()->format('Y-m')
                        ? 'Pesanan Masuk Bulan Ini'
                        : 'Pesanan Masuk '.$selectedMonthLabel,
                    'value' => (string) $periodOrders->count(),
                    'badge' => $orderChange,
                    'tone' => 'success',
                    'icon' => 'bag',
                ],
                [
                    'label' => 'Perlu Verifikasi Resep',
                    'value' => (string) $verificationCount,
                    'badge' => $verificationCount > 0 ? 'Butuh Tindakan' : 'Tidak ada antrean',
                    'tone' => 'warning',
                    'icon' => 'clipboard',
                ],
                [
                    'label' => 'Status Sinkronisasi Stok',
                    'value' => 'Tersimpan',
                    'detail' => number_format(Medicine::count(), 0, ',', '.').' SKU',
                    'tone' => 'success',
                    'icon' => 'refresh',
                ],
                [
                    'label' => 'Total Penjualan '.$selectedMonthLabel,
                    'value' => 'Rp '.number_format($revenue, 0, ',', '.'),
                    'tone' => 'success',
                    'icon' => 'chart',
                ],
            ],
            'salesTrend' => $this->salesTrend($periodStart),
            'recentActivities' => $periodOrders
                ->take(5)
                ->map(fn (Order $order): array => $this->formatActivity($order))
                ->values()
                ->all(),
            'metrics' => [
                'orderCount' => $periodOrders->count(),
                'verificationCount' => $verificationCount,
                'syncStatus' => 'Tersimpan',
                'skuCount' => Medicine::count(),
                'revenue' => $revenue,
            ],
        ];
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function parsePeriod(mixed $month, mixed $year): array
    {
        if ($month === null && $year === null) {
            return [12, 2026];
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

        abort_unless($monthNumber >= 1 && $monthNumber <= 12 && $yearNumber >= 1999 && $yearNumber <= 2026, 404);

        return [$monthNumber, $yearNumber];
    }

    /**
     * @return list<array<string, int|float|string|bool>>
     */
    private function salesTrend(CarbonImmutable $periodStart): array
    {
        $trendStart = $periodStart->subMonths(5)->startOfMonth();
        $trendEnd = $periodStart->endOfMonth();
        $ordersByPeriod = Order::query()
            ->with('items')
            ->where('payment_status', 'paid')
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->whereBetween('placed_at', [$trendStart, $trendEnd])
            ->get()
            ->groupBy(static fn (Order $order): string => $order->placed_at->format('Y-m'));
        $points = [];

        for ($offset = 5; $offset >= 0; $offset--) {
            $date = $periodStart->subMonths($offset);
            if ($date->year < 1999) {
                continue;
            }

            $period = $date->format('Y-m');
            $paidOrders = $ordersByPeriod->get($period, collect());
            $free = (int) $paidOrders->sum(
                static fn (Order $order): int => (int) $order->items
                    ->where('medicine_type', Medicine::TYPE_OTC)
                    ->sum('subtotal')
            );
            $prescription = (int) $paidOrders->sum(
                static fn (Order $order): int => (int) $order->items
                    ->where('medicine_type', Medicine::TYPE_PRESCRIPTION)
                    ->sum('subtotal')
            );
            $total = $free + $prescription;

            $points[] = [
                'period' => $period,
                'month' => self::MONTH_ABBREVIATIONS[$date->month - 1],
                'label' => self::MONTH_NAMES[$date->month - 1].' '.$date->year,
                'year' => $date->year,
                'free' => $free,
                'prescription' => $prescription,
                'total' => $total,
                'isSelected' => $period === $periodStart->format('Y-m'),
            ];
        }

        $maximum = max(1, max(array_map(
            static fn (array $point): int => max($point['free'], $point['prescription']),
            $points
        )));

        foreach ($points as &$point) {
            $point['freeHeight'] = round($point['free'] / $maximum * 100, 1);
            $point['prescriptionHeight'] = round($point['prescription'] / $maximum * 100, 1);
            $point['freeDisplay'] = $this->formatRevenueDisplay($point['free']);
            $point['prescriptionDisplay'] = $this->formatRevenueDisplay($point['prescription']);
        }
        unset($point);

        return $points;
    }

    /**
     * @return array<string, string>
     */
    private function formatActivity(Order $order): array
    {
        $status = match ($order->status) {
            Order::STATUS_COMPLETED => ['Selesai', 'success'],
            Order::STATUS_CANCELLED => ['Dibatalkan', 'warning'],
            default => match (true) {
                $order->prescription_status === 'pending',
                $order->prescription_status === 'resubmission_requested',
                $order->payment_status === 'pending_verification' => ['Verifikasi', 'warning'],
                $order->pickup_status === 'ready' => ['Siap Diambil', 'info'],
                $order->payment_status === 'paid' => ['Diproses', 'info'],
                default => ['Menunggu Pembayaran', 'warning'],
            },
        };
        $items = $order->items
            ->map(static fn ($item): string => $item->quantity.'x '.$item->medicine_name)
            ->implode(' + ');

        return [
            'id' => '#'.$order->code,
            'customer' => $order->recipient_name,
            'item' => $items,
            'amount' => 'Rp '.number_format($order->total_amount, 0, ',', '.'),
            'status' => $status[0],
            'tone' => $status[1],
            'date' => $order->placed_at?->format('d M Y, H.i') ?? '-',
        ];
    }

    private function formatRevenueDisplay(int $amount): string
    {
        if ($amount < 1_000_000) {
            return 'Rp '.number_format($amount, 0, ',', '.');
        }

        $formatted = number_format($amount / 1_000_000, 1, ',', '.');
        $formatted = preg_replace('/,0$/', '', $formatted) ?? $formatted;

        return 'Rp '.$formatted.' jt';
    }
}
