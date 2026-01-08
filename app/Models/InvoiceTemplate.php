<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceTemplate extends Model
{
    protected $fillable = ['name', 'html_content', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean'
    ];
}
