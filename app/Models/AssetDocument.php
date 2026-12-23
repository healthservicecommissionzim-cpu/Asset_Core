<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AssetDocument extends Model
{
    use Auditable, SoftDeletes;

    public const TYPES = ['insurance' => 'Insurance', 'road_licence' => 'Road licence', 'fitness' => 'Fitness certificate',
        'registration' => 'Registration book', 'warranty' => 'Warranty', 'invoice' => 'Invoice', 'manual' => 'Manual', 'other' => 'Other'];

    protected $guarded = [];
    protected $casts = ['expires_on' => 'date'];

    public function asset() { return $this->belongsTo(Asset::class); }
    public function uploader() { return $this->belongsTo(User::class, 'uploaded_by'); }

    public function expiryState(): ?string
    {
        if (! $this->expires_on) return null;
        return $this->expires_on->isPast() ? 'expired' : ($this->expires_on->diffInDays(today()) <= 30 ? 'expiring' : 'valid');
    }
}
