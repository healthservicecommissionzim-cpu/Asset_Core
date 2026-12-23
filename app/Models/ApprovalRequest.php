<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class ApprovalRequest extends Model
{
    use Auditable;

    protected $guarded = [];
    protected $casts = ['payload' => 'array', 'decided_at' => 'datetime'];

    public function subject() { return $this->morphTo(); }
    public function requester() { return $this->belongsTo(User::class, 'requested_by'); }
    public function decider() { return $this->belongsTo(User::class, 'decided_by'); }

    public function scopePending($q) { return $q->where('status', 'pending'); }
}
