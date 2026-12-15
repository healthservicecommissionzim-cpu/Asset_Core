<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

/** Mandatory checklist when ICT equipment comes back from an employee (offboarding / return). */
class DataWipeCheck extends Model
{
    use Auditable;

    public const ITEMS = [
        'data_backed_up' => 'User data backed up, or confirmed not needed',
        'accounts_signed_out' => 'User accounts signed out and removed',
        'storage_wiped' => 'Storage securely wiped / device reset',
        'licences_released' => 'Software licences released',
        'tag_verified' => 'Asset tag and serial number verified',
    ];

    protected $guarded = [];
    protected $casts = ['items' => 'array', 'completed_at' => 'datetime'];

    public function asset() { return $this->belongsTo(Asset::class); }
    public function completer() { return $this->belongsTo(User::class, 'completed_by'); }
    public function isPending(): bool { return $this->completed_at === null; }
}
