<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Medicine extends Model
{
    use HasFactory;

    public const TYPE_OTC = 'otc';

    public const TYPE_PRESCRIPTION = 'prescription';

    protected $fillable = [
        'sku',
        'name',
        'category',
        'type',
        'unit',
        'price',
        'stock',
        'photo_path',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'stock' => 'integer',
        ];
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
