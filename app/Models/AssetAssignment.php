<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class AssetAssignment extends Model
{
    use Auditable;

    protected $guarded = [];

    protected $casts = [
        'checked_out_at' => 'datetime',
        'due_at' => 'datetime',
        'checked_in_at' => 'datetime',
        'ack_at' => 'datetime',
        'requires_ack' => 'boolean',
    ];

    public function asset() { return $this->belongsTo(Asset::class); }
    public function assignee() { return $this->morphTo(); }
    public function checkedOutBy() { return $this->belongsTo(User::class, 'checked_out_by'); }
    public function checkedInBy() { return $this->belongsTo(User::class, 'checked_in_by'); }

    public function isOpen(): bool { return $this->checked_in_at === null; }
    public function isOverdue(): bool { return $this->isOpen() && $this->due_at && $this->due_at->isPast(); }
}
