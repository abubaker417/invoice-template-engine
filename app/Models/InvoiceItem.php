<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    protected $fillable = [
        'invoice_id',
        'title',
        'description',
        'quantity',
        'price',
        'total'
    ];

    // Auto-calculate total when saving
    protected static function booted()
    {
        // Update invoice before insert/update
        static::saving(function ($item) {
            $item->total = $item->quantity * $item->price;
        });

        // Update invoice total after save
        static::saved(function ($item) {
            $item->invoice->calculateTotals();
        });
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }
}
