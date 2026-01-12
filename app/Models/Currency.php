<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Currency extends Model
{
    protected $fillable = [
        'code',
        'name',
        'symbol',
        'exchange_rate',
        'is_base',
        'is_active'
    ];

    protected $casts = [
        'exchange_rate' => 'decimal:6',
        'is_base' => 'boolean',
        'is_active' => 'boolean',
    ];

    // Get base currency
    public static function getBase()
    {
        return static::where('is_base', true)->first();
    }

    // Get active currencies
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // Format amount with currency symbol
    public function format($amount)
    {
        return $this->symbol . ' ' . number_format($amount, 2);
    }

    // Convert amount to base currency
    public function toBase($amount)
    {
        return $amount / $this->exchange_rate;
    }

    // Convert amount from base currency
    public function fromBase($amount)
    {
        return $amount * $this->exchange_rate;
    }
}
