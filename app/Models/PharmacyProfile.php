<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PharmacyProfile extends Model
{
    protected $fillable = [
        'name',
        'responsible_pharmacist',
        'operating_hours',
        'whatsapp_number',
        'address',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->orderBy('id');
    }
}
