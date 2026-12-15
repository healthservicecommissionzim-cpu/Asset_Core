<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AuditSession extends Model
{
    use Auditable;

    protected $guarded = [];
    protected $casts = ['started_at' => 'datetime', 'submitted_at' => 'datetime', 'signed_off_at' => 'datetime'];

    public function location() { return $this->belongsTo(Location::class); }
    public function branch() { return $this->belongsTo(Branch::class); }
    public function starter() { return $this->belongsTo(User::class, 'started_by'); }
    public function signer() { return $this->belongsTo(User::class, 'signed_off_by'); }
    public function items() { return $this->hasMany(AuditItem::class); }

    public function isOpen(): bool { return $this->status === 'open'; }

    /** Super Admin and Finance see every audit; everyone else sees their own branch and their own audits. */
    public function scopeVisibleTo(Builder $q, User $u): Builder
    {
        if ($u->hasAnyRole(['super-admin', 'accounts'])) {
            return $q;
        }
        return $q->where(fn (Builder $w) => $w->where('started_by', $u->id)
            ->when($u->branch_id, fn (Builder $x) => $x->orWhere('branch_id', $u->branch_id)));
    }
}
