<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class ImportBatch extends Model
{
    use Auditable;

    protected $guarded = [];
    protected $casts = ['mapping' => 'array', 'options' => 'array'];

    public function user() { return $this->belongsTo(User::class); }
    public function assets() { return $this->hasMany(Asset::class); }
}
