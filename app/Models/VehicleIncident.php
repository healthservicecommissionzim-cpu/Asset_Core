<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class VehicleIncident extends Model
{
    use Auditable;

    protected $guarded = [];
    protected $casts = ['occurred_at' => 'datetime', 'estimated_cost' => 'decimal:2'];

    public function asset() { return $this->belongsTo(Asset::class); }
    public function reporter() { return $this->belongsTo(User::class, 'reported_by'); }
}
