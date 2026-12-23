<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SoftwareLicense extends Model
{
    use Auditable, SoftDeletes;

    protected $guarded = [];
    protected $casts = ['expires_on' => 'date', 'license_key' => 'encrypted', 'cost' => 'decimal:2'];
    protected $hidden = ['license_key'];

    public function vendor() { return $this->belongsTo(Vendor::class); }
    public function seats() { return $this->hasMany(LicenseSeat::class); }

    public function seatsUsed(): int { return $this->seats_count ?? $this->seats()->count(); }
    public function seatsFree(): int { return max(0, $this->seats_total - $this->seatsUsed()); }

    public function maskedKey(): string
    {
        return $this->license_key ? '••••'.substr($this->license_key, -4) : '—';
    }
}
