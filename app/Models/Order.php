<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
<<<<<<< HEAD

class Order extends Model
{
    protected $fillable = [
        'customer_name', 'contact_number', 'pickup_method', 'pickup_time',
        'prescription_photo_path', 'subtotal', 'service_fee', 'pickup_fee', 'total', 'status'
    ];

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }
=======
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_AWAITING_PRESCRIPTION_REVIEW = 'awaiting_prescription_review';

    public const STATUS_AWAITING_PAYMENT_VERIFICATION = 'awaiting_payment_verification';

    public const STATUS_AWAITING_PAYMENT = 'awaiting_payment';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_READY_FOR_PICKUP = 'ready_for_pickup';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'user_id',
        'code',
        'recipient_name',
        'recipient_phone',
        'status',
        'prescription_status',
        'payment_status',
        'pickup_status',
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
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'integer',
            'placed_at' => 'datetime',
            'payment_verified_at' => 'datetime',
            'inventory_deducted_at' => 'datetime',
            'inventory_restored_at' => 'datetime',
            'ready_for_pickup_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'reminder_requested_at' => 'datetime',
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
>>>>>>> 106e3ab9718cfacb943fc6cb7926ec97fb6bdd54
}
