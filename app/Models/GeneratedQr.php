<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GeneratedQr extends Model
{
    protected $fillable = [
        'batch_id',
        'product_id',
        'batch_code',
        'product_code',
        'serial_number',
        'serial_code',
        'uid',
    ];

    protected $casts = [
        'serial_number' => 'integer',
    ];

    public function batch()
    {
        return $this->belongsTo(Batch::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
