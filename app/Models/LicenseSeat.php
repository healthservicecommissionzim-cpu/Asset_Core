<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class LicenseSeat extends Model
{
    use Auditable;

    protected $guarded = [];

    public function license() { return $this->belongsTo(SoftwareLicense::class, 'software_license_id'); }
    public function asset() { return $this->belongsTo(Asset::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function assigner() { return $this->belongsTo(User::class, 'assigned_by'); }
}
