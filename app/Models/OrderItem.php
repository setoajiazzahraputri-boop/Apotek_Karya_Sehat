<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
<<<<<<< HEAD
=======
use Illuminate\Database\Eloquent\Relations\BelongsTo;
>>>>>>> 106e3ab9718cfacb943fc6cb7926ec97fb6bdd54

class OrderItem extends Model
{
    protected $fillable = [
<<<<<<< HEAD
        'order_id', 'medicine_slug', 'medicine_name', 'price', 'quantity', 'image'
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
=======
        'order_id',
        'medicine_id',
        'line_number',
        'medicine_sku',
        'medicine_name',
        'medicine_type',
        'quantity',
        'unit',
        'unit_price',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'line_number' => 'integer',
            'quantity' => 'integer',
            'unit_price' => 'integer',
            'subtotal' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }
>>>>>>> 106e3ab9718cfacb943fc6cb7926ec97fb6bdd54
}
