<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class IctDetail extends Model
{
    use Auditable;

    protected $guarded = [];
    protected $casts = ['requires_wipe' => 'boolean'];

    public function asset() { return $this->belongsTo(Asset::class); }
}
