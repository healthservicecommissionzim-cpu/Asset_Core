<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VehicleTrip extends Model
{
    protected $guarded = [];
    protected $casts = ['started_at' => 'datetime', 'ended_at' => 'datetime'];

    public function asset() { return $this->belongsTo(Asset::class); }
    public function driver() { return $this->belongsTo(User::class, 'driver_id'); }
    public function getDistanceAttribute(): int { return $this->end_odometer - $this->start_odometer; }
}
