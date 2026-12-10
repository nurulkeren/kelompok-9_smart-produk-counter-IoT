<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Batch extends Model
{
    protected $fillable = ['batch_code', 'last_product_number', 'target_jumlah', 'status'];

    protected $casts = [
        'last_product_number' => 'integer',
        'target_jumlah' => 'integer',
    ];

    public function products()
    {
        return $this->hasMany(Product::class)->orderBy('product_number')->orderBy('id');
    }

    public function generatedQrs()
    {
        return $this->hasMany(GeneratedQr::class);
    }

    public function scanLogs()
    {
        return $this->hasMany(ScanLog::class);
    }
}