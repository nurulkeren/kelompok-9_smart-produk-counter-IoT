<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IssuedUid extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'batch_code',
        'product_code',
        'product_number',
        'serial_number',
        'uid',
        'created_at',
    ];

    protected $casts = [
        'product_number' => 'integer',
        'serial_number' => 'integer',
        'created_at' => 'datetime',
    ];
}
