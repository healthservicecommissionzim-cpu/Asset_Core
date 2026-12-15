<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class VehicleDetail extends Model
{
    use Auditable;

    protected $guarded = [];
    protected $casts = [
        'insurance_expiry' => 'date', 'road_licence_expiry' => 'date',
        'last_service_date' => 'date', 'odometer_updated_at' => 'datetime',
    ];

    public function asset() { return $this->belongsTo(Asset::class); }
    public function driver() { return $this->belongsTo(User::class, 'assigned_driver_id'); }

    public function kmSinceService(): int { return max(0, $this->odometer_km - $this->last_service_km); }
    public function kmToService(): int { return $this->service_interval_km - $this->kmSinceService(); }

    /** ok | due_soon (within 500 km) | overdue */
    public function serviceStatus(): string
    {
        $left = $this->kmToService();
        return $left <= 0 ? 'overdue' : ($left <= 500 ? 'due_soon' : 'ok');
    }
}
