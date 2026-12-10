<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    public const MAX_SERIAL_PER_PRODUCT = 10;

    protected $fillable = ['batch_id', 'product_code', 'product_number', 'last_serial_number'];

    protected $casts = [
        'product_number' => 'integer',
        'last_serial_number' => 'integer',
    ];

    public function batch()
    {
        return $this->belongsTo(Batch::class);
    }

    public function generatedQrs()
    {
        return $this->hasMany(GeneratedQr::class)->orderBy('serial_number');
    }

    public function scanLogs()
    {
        return $this->hasMany(ScanLog::class);
    }

    public function remainingQuota(): int
    {
        return max(0, self::MAX_SERIAL_PER_PRODUCT - (int) $this->last_serial_number);
    }
}