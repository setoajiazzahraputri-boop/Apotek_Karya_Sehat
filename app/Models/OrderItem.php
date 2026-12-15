<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
<<<<<<< HEAD
=======
    use HasFactory;

>>>>>>> cce3266ef383c9069f3fcc7a726e0128670f7410
    protected $fillable = [
        'order_id',
        'name',
        'dosage',
        'unit',
        'quantity',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'subtotal' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
<<<<<<< HEAD

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }
}
=======
}
>>>>>>> cce3266ef383c9069f3fcc7a726e0128670f7410
