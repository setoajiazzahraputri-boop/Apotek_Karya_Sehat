<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
}
