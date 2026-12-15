<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class WorkOrder extends Model
{
    use Auditable;

    protected $guarded = [];
    protected $casts = ['reported_at' => 'datetime', 'started_at' => 'datetime', 'completed_at' => 'datetime', 'moved_asset' => 'boolean'];

    public function asset() { return $this->belongsTo(Asset::class); }
    public function plan() { return $this->belongsTo(MaintenancePlan::class, 'plan_id'); }
    public function reporter() { return $this->belongsTo(User::class, 'reported_by'); }
    public function assignee() { return $this->belongsTo(User::class, 'assigned_to'); }
    public function costs() { return $this->hasMany(WorkOrderCost::class)->latest('id'); }

    public function isOpen(): bool { return in_array($this->status, ['open', 'in_progress'], true); }
    public function totalCost(): float { return (float) $this->costs()->sum('amount'); }

    /** Tickets for assets you can see, plus any you reported yourself. */
    public function scopeVisibleTo(Builder $q, User $u): Builder
    {
        return $q->where(fn (Builder $w) => $w->whereIn('asset_id', Asset::visibleTo($u)->select('assets.id'))->orWhere('reported_by', $u->id));
    }
}
