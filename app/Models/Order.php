<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_AWAITING_PRESCRIPTION_REVIEW = 'awaiting_prescription_review';
    public const STATUS_AWAITING_PAYMENT = 'awaiting_payment';
    public const STATUS_AWAITING_PAYMENT_VERIFICATION = 'awaiting_payment_verification';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_READY_FOR_PICKUP = 'ready_for_pickup';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    use HasFactory;

    protected $fillable = [
        'user_id',
        'code',
        'recipient_name',
        'recipient_phone',
        'pickup_method',
        'pickup_time',
        'reference',
        'title',
        'details',
        'status',
        'prescription_status',
        'payment_method',
        'payment_status',
        'pickup_status',
        'subtotal',
        'service_fee',
        'pickup_fee',
        'total_amount',
        'notes',
        'rejection_reason',
        'placed_at',
        'payment_verified_at',
        'ready_for_pickup_at',
        'picked_up_at',
        'picked_up_by',
        'reminder_requested_by',
        'reminder_requested_at',
        'total',
        'verified_at',
        'payment_confirmed_at',
        'preparing_at',
        'ready_at',
        'pickup_deadline',
        'pickup_window_start',
        'pickup_window_end',
        'pickup_counter',
        'pharmacist_name',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'integer',
            'service_fee' => 'integer',
            'pickup_fee' => 'integer',
            'total_amount' => 'integer',
            'placed_at' => 'datetime',
            'payment_verified_at' => 'datetime',
            'inventory_deducted_at' => 'datetime',
            'inventory_restored_at' => 'datetime',
            'ready_for_pickup_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'reminder_requested_at' => 'datetime',
            'total' => 'decimal:2',
            'verified_at' => 'datetime',
            'payment_confirmed_at' => 'datetime',
            'preparing_at' => 'datetime',
            'ready_at' => 'datetime',
            'pickup_deadline' => 'datetime',
            'pickup_window_start' => 'datetime',
            'pickup_window_end' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function currentTrackingStage(): int
    {
        $status = strtolower($this->status);

        if ($this->isCompleted()) {
            return 6;
        }

        if ($this->isReadyForPickup()) {
            return 5;
        }

        if (str_contains($status, 'siapkan') || str_contains($status, 'disiapkan') || str_contains($status, 'menyiapkan')) {
            return 4;
        }

        if (str_contains($status, 'pembayaran') || str_contains($status, 'lunas')) {
            return 3;
        }

        if (str_contains($status, 'resep') || str_contains($status, 'verifikasi')) {
            return 2;
        }

        return 1;
    }

    public function isReadyForPickup(): bool
    {
        $status = strtolower(trim($this->status));

        return $status === 'ready_for_pickup'
            || $status === 'siap diambil'
            || $status === 'siap diambil di apotek';
    }

    public function isCompleted(): bool
    {
        $status = strtolower(trim($this->status));

        return $status === 'completed'
            || $status === 'selesai'
            || $status === 'pesanan selesai'
            || $status === 'pesanan selesai & diserahkan';
    }

    public function displayStatus(): string
    {
        if ($this->isCompleted()) {
            return 'Pesanan Selesai';
        }

        if ($this->isReadyForPickup() && $this->isPayAtCashier()) {
            return 'Siap diambil · Bayar di kasir';
        }

        return $this->isReadyForPickup() ? 'Siap diambil' : $this->status;
    }

    public function isPayAtCashier(): bool
    {
        $method = strtolower(trim($this->payment_method ?? ''));
        $status = strtolower(trim($this->payment_status ?? ''));

        return $method === 'bayar_di_kasir'
            || $method === 'pay_at_cashier'
            || $status === 'unpaid'
            || $status === 'belum_dibayar';
    }

    public function trackingStages(): array
    {
        $currentStage = $this->currentTrackingStage();
        $payAtCashier = $this->isPayAtCashier();

        if ($this->isCompleted()) {
            $completedStages = [
                [
                    'title' => 'Pesanan dibuat',
                    'timestamp' => $this->created_at,
                    'description' => 'Pesanan dan resep dokter diterima.',
                ],
                [
                    'title' => 'Pembayaran terkonfirmasi',
                    'timestamp' => $this->payment_confirmed_at,
                    'description' => strtoupper($this->payment_method ?? 'QRIS').', Rp '.number_format((float) $this->total, 0, ',', '.').'. Status lunas.',
                ],
                [
                    'title' => 'Resep diverifikasi apoteker',
                    'timestamp' => $this->verified_at,
                    'description' => 'Dosis dan aturan pakai sudah diperiksa '.($this->pharmacist_name ? 'apt. '.$this->pharmacist_name.'.' : 'oleh apoteker.'),
                ],
                [
                    'title' => 'Obat selesai disiapkan',
                    'timestamp' => $this->preparing_at,
                    'description' => 'Notifikasi WhatsApp siap diambil telah dikirim.',
                ],
                [
                    'title' => 'Pesanan selesai & diserahkan',
                    'timestamp' => $this->completed_at,
                    'description' => 'Obat diserahkan kepada '.$this->customer->name.' di kasir resep Apotek Karya Sehat.',
                ],
            ];

            return array_map(function (array $stage, int $index): array {
                $stage['number'] = $index + 1;
                $stage['state'] = 'completed';

                return $stage;
            }, $completedStages, array_keys($completedStages));
        }

        $stages = [
            [
                'title' => 'Pesanan dibuat',
                'timestamp' => $this->created_at,
                'description' => 'Pesanan dan resep dokter diterima.',
            ],
            [
                'title' => 'Resep diverifikasi apoteker',
                'timestamp' => $this->verified_at,
                'description' => 'Resep telah diverifikasi oleh apoteker.',
            ],
            [
                'title' => $payAtCashier ? 'Bayar di kasir dipilih' : 'Pembayaran terkonfirmasi',
                'timestamp' => $this->payment_confirmed_at,
                'description' => $payAtCashier
                    ? 'Belum dibayar. Bayar Rp '.number_format((float) $this->total, 0, ',', '.').' saat mengambil obat.'
                    : 'Pembayaran pesanan telah dikonfirmasi.',
            ],
            [
                'title' => $this->isReadyForPickup() ? 'Obat selesai disiapkan' : 'Obat sedang disiapkan',
                'timestamp' => $this->preparing_at,
                'description' => $this->isReadyForPickup()
                    ? 'Obat sudah dikemas beserta etiket aturan pakai.'
                    : 'Apoteker menyiapkan dan mengemas obat Anda.',
            ],
            [
                'title' => $this->isReadyForPickup() ? 'Siap diambil di apotek' : 'Siap diambil',
                'timestamp' => $this->ready_at,
                'description' => $this->isReadyForPickup()
                    ? 'Notifikasi WhatsApp telah dikirim ke '.$this->customer->phone.'.'
                    : 'Anda akan diberi tahu lewat WhatsApp.',
                'active_label' => $this->isReadyForPickup()
                    ? ($payAtCashier
                        ? 'Bayar di kasir saat mengambil obat'
                        : 'Silakan ambil obat di kasir resep')
                    : null,
            ],
            [
                'title' => 'Pesanan selesai',
                'timestamp' => $this->completed_at,
                'description' => $payAtCashier
                    ? 'Petugas mencatat pembayaran dan serah terima.'
                    : 'Petugas menutup pesanan setelah obat diserahkan.',
            ],
        ];

        return array_map(function (array $stage, int $index) use ($currentStage): array {
            $stageNumber = $index + 1;
            $stage['number'] = $stageNumber;
            $stage['state'] = match (true) {
                $currentStage === 6 => 'completed',
                $stageNumber < $currentStage => 'completed',
                $stageNumber === $currentStage => 'active',
                default => 'pending',
            };

            return $stage;
        }, $stages, array_keys($stages));
    }
}
