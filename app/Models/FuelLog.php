<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FuelLog extends Model
{
    protected $guarded = [];
    protected $casts = ['filled_at' => 'date', 'litres' => 'decimal:2', 'total_cost' => 'decimal:2'];

    public function asset() { return $this->belongsTo(Asset::class); }
    public function user() { return $this->belongsTo(User::class); }
}
