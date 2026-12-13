<?php

namespace App\Services\Admin;

use App\Models\Medicine;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class OrderReportData
{
    private const PAGE_SIZE = 6;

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

    private const STATUS_LABELS = [
        'all' => 'Semua Status',
        'completed' => 'Selesai',
        'processing' => 'Diproses',
        'verification' => 'Verifikasi',
        'awaiting_payment' => 'Menunggu Pembayaran',
        'cancelled' => 'Dibatalkan',
    ];

    public function __construct(private DashboardReportData $dashboardData) {}

    /**
     * @return array<string, mixed>
     */
    public function forPeriod(
        mixed $month = null,
        mixed $year = null,
        mixed $status = 'all',
        mixed $search = '',
        mixed $page = 1
    ): array {
        return $this->build($month, $year, $status, $search, $page);
    }

    /**
     * @return array<string, mixed>
     */
    public function forDownload(
        mixed $month = null,
        mixed $year = null,
        mixed $status = 'all',
        mixed $search = ''
    ): array {
        return $this->build($month, $year, $status, $search, 1, true);
    }

    /**
     * @return array<string, mixed>
     */
    private function build(
        mixed $month,
        mixed $year,
        mixed $status,
        mixed $search,
        mixed $page,
        bool $forDownload = false
    ): array {
        $dashboard = $this->dashboardData->forPeriod($month, $year);
        abort_unless(is_string($status) && array_key_exists($status, self::STATUS_LABELS), 404);
        abort_unless(is_string($search), 404);

        $search = trim($search);
        abort_unless(mb_strlen($search) <= 100, 404);

        $selectedPeriod = $dashboard['selectedPeriod'];
        $selectedStatus = $status;
        $baseQuery = $this->ordersForPeriod($selectedPeriod);
        $statusCounts = [];
        foreach (array_keys(self::STATUS_LABELS) as $statusValue) {
            $statusCounts[$statusValue] = $statusValue === 'all'
                ? (clone $baseQuery)->count()
                : $this->ordersForPeriod($selectedPeriod, $statusValue)->count();
        }

        $filteredQuery = $this->ordersForPeriod($selectedPeriod, $selectedStatus, $search);
        $orderCount = (clone $filteredQuery)->count();
        $completedCount = (clone $filteredQuery)->where('status', Order::STATUS_COMPLETED)->count();
        $inProgressCount = (clone $filteredQuery)->where(function (Builder $query): void {
            $this->applyStatusCondition($query, 'processing');
            $query->orWhere(function (Builder $verification): void {
                $this->applyStatusCondition($verification, 'verification');
            });
        })->count();
        $cancelledCount = (clone $filteredQuery)->where('status', Order::STATUS_CANCELLED)->count();
        $revenue = (int) (clone $filteredQuery)
            ->where('payment_status', 'paid')
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->sum('total_amount');
        $completionRate = $orderCount > 0 ? round($completedCount / $orderCount * 100, 1) : 0;
        $comparisonLabel = null;

        if ($selectedStatus === 'all' && $search === '') {
            $periodStart = $this->periodStart($selectedPeriod);
            $previousPeriod = $periodStart->subMonth()->format('Y-m');
            $previousCount = $this->ordersForPeriod($previousPeriod)->count();

            if ($previousCount > 0) {
                $change = (int) round(($orderCount - $previousCount) / $previousCount * 100);
                $comparisonLabel = sprintf('%s %d%% dari bulan lalu', $change >= 0 ? '↑' : '↓', abs($change));
            }
        }

        $report = [
            'selectedMonth' => $dashboard['selectedMonth'],
            'selectedYear' => $dashboard['selectedYear'],
            'selectedPeriod' => $selectedPeriod,
            'selectedMonthLabel' => $dashboard['selectedMonthLabel'],
            'availableMonths' => $dashboard['availableMonths'],
            'availableYears' => range(2026, 1999),
            'selectedStatus' => $selectedStatus,
            'selectedStatusLabel' => self::STATUS_LABELS[$selectedStatus],
            'statusLabels' => self::STATUS_LABELS,
            'statusCounts' => $statusCounts,
            'search' => $search,
            'activeAdminNav' => 'order-reports',
            'metrics' => [
                'orderCount' => $orderCount,
                'completedCount' => $completedCount,
                'inProgressCount' => $inProgressCount,
                'cancelledCount' => $cancelledCount,
                'completionRate' => $completionRate,
                'revenue' => $revenue,
                'comparisonLabel' => $comparisonLabel,
            ],
        ];

        if ($forDownload) {
            $report['orders'] = (clone $filteredQuery)
                ->with(['items'])
                ->orderByDesc('placed_at')
                ->get()
                ->map(fn (Order $order): array => $this->formatOrder($order))
                ->all();

            return $report;
        }

        abort_unless(
            (is_string($page) || is_int($page))
            && ctype_digit((string) $page)
            && (int) $page >= 1,
            404
        );
        $requestedPage = (int) $page;
        $pageCount = max(1, (int) ceil($orderCount / self::PAGE_SIZE));
        $currentPage = min($requestedPage, $pageCount);

        $query = [
            'month' => $dashboard['selectedMonth'],
            'year' => $dashboard['selectedYear'],
            'status' => $selectedStatus,
            'search' => $search,
        ];
        $orders = (clone $filteredQuery)
            ->with(['items'])
            ->orderByDesc('placed_at')
            ->paginate(self::PAGE_SIZE, ['*'], 'page', $currentPage)
            ->appends($query);
        $orders->setCollection(
            $orders->getCollection()
                ->map(fn (Order $order): array => $this->formatOrder($order))
        );

        $report['orders'] = $orders;
        $report['currentPage'] = $orders->currentPage();
        $report['perPage'] = self::PAGE_SIZE;

        return $report;
    }

    private function ordersForPeriod(string $period, string $status = 'all', string $search = ''): Builder
    {
        [$start, $end] = [$this->periodStart($period), $this->periodStart($period)->endOfMonth()];
        $query = Order::query()->whereBetween('placed_at', [$start, $end]);

        if ($status !== 'all') {
            $query->where(function (Builder $statusQuery) use ($status): void {
                $this->applyStatusCondition($statusQuery, $status);
            });
        }

        if ($search !== '') {
            $query->where(function (Builder $searchQuery) use ($search): void {
                $term = '%'.$search.'%';
                $searchQuery
                    ->where('code', 'like', $term)
                    ->orWhere('recipient_name', 'like', $term)
                    ->orWhereHas('customer', static fn (Builder $customerQuery) => $customerQuery->where('name', 'like', $term))
                    ->orWhereHas('items', static function (Builder $itemQuery) use ($term): void {
                        $itemQuery->where('medicine_name', 'like', $term)
                            ->orWhere('medicine_sku', 'like', $term);
                    });
            });
        }

        return $query;
    }

    private function applyStatusCondition(Builder $query, string $status): void
    {
        match ($status) {
            'completed' => $query->where('status', Order::STATUS_COMPLETED),
            'cancelled' => $query->where('status', Order::STATUS_CANCELLED),
            'awaiting_payment' => $query
                ->whereIn('status', [Order::STATUS_PENDING, Order::STATUS_AWAITING_PAYMENT])
                ->whereNotIn('prescription_status', ['pending', 'resubmission_requested'])
                ->where('payment_status', '!=', 'pending_verification'),
            'verification' => $query->where(function (Builder $verification): void {
                $verification
                    ->whereNotIn('status', [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED])
                    ->where(function (Builder $checks): void {
                        $checks
                            ->whereIn('prescription_status', ['pending', 'resubmission_requested'])
                            ->orWhere('payment_status', 'pending_verification')
                            ->orWhereNotIn('status', [
                                Order::STATUS_PENDING,
                                Order::STATUS_AWAITING_PAYMENT,
                                Order::STATUS_PROCESSING,
                                Order::STATUS_READY_FOR_PICKUP,
                                Order::STATUS_COMPLETED,
                                Order::STATUS_CANCELLED,
                            ]);
                    });
            }),
            'processing' => $query
                ->whereIn('status', [Order::STATUS_PROCESSING, Order::STATUS_READY_FOR_PICKUP])
                ->whereNotIn('prescription_status', ['pending', 'resubmission_requested'])
                ->where('payment_status', '!=', 'pending_verification'),
            default => $query,
        };
    }

    /**
     * @return array{id: string, date: string, customer: string, medicines: string, type: string, status: string, amount: int}
     */
    private function formatOrder(Order $order): array
    {
        $isPrescription = $order->prescription_status !== 'not_required'
            || $order->items->contains('medicine_type', Medicine::TYPE_PRESCRIPTION);
        $summary = $order->items
            ->map(static fn ($item): string => $item->medicine_name.' × '.$item->quantity)
            ->implode(' + ');

        return [
            'id' => $order->code,
            'date' => $order->placed_at?->format('d M Y, H.i') ?? '-',
            'customer' => $order->recipient_name,
            'medicines' => $summary,
            'type' => $isPrescription ? 'Obat Resep' : 'Obat Bebas',
            'status' => $this->statusFor($order),
            'amount' => $order->total_amount,
        ];
    }

    private function statusFor(Order $order): string
    {
        if ($order->status === Order::STATUS_COMPLETED) {
            return 'completed';
        }

        if ($order->status === Order::STATUS_CANCELLED) {
            return 'cancelled';
        }

        if (in_array($order->prescription_status, ['pending', 'resubmission_requested'], true)
            || $order->payment_status === 'pending_verification'
            || in_array($order->status, [
                Order::STATUS_AWAITING_PRESCRIPTION_REVIEW,
                Order::STATUS_AWAITING_PAYMENT_VERIFICATION,
            ], true)) {
            return 'verification';
        }

        if (in_array($order->status, [Order::STATUS_PENDING, Order::STATUS_AWAITING_PAYMENT], true)) {
            return 'awaiting_payment';
        }

        return in_array($order->status, [Order::STATUS_PROCESSING, Order::STATUS_READY_FOR_PICKUP], true)
            ? 'processing'
            : 'verification';
    }

    private function periodStart(string $period): CarbonImmutable
    {
        [$year, $month] = array_map('intval', explode('-', $period));

        return CarbonImmutable::create($year, $month, 1)->startOfDay();
    }
}
