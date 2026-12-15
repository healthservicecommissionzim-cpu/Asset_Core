<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ResourceRequest extends Model
{
    use Auditable;

    public const STATUSES = ['submitted' => 'Waiting for approval', 'approved' => 'Approved', 'rejected' => 'Rejected', 'ordered' => 'Ordered', 'received' => 'Received', 'issued' => 'Issued', 'cancelled' => 'Cancelled'];

    protected $guarded = [];
    protected $casts = ['needed_by' => 'date', 'expected_at' => 'date', 'decided_at' => 'datetime', 'ordered_at' => 'datetime', 'received_at' => 'datetime', 'issued_at' => 'datetime', 'estimated_cost' => 'decimal:2'];

    public function requester() { return $this->belongsTo(User::class, 'requested_by'); }
    public function category() { return $this->belongsTo(Category::class); }
    public function department() { return $this->belongsTo(Department::class); }
    public function vendor() { return $this->belongsTo(Vendor::class); }
    public function decider() { return $this->belongsTo(User::class, 'decided_by'); }
    public function assets() { return $this->hasMany(Asset::class, 'request_id'); }

    public function statusLabel(): string { return self::STATUSES[$this->status] ?? $this->status; }
    public function isOpen(): bool { return ! in_array($this->status, ['rejected', 'issued', 'cancelled'], true); }
    public function remaining(): int { return max(0, $this->quantity - $this->issued_count); }

    /** IT, Procurement and Accounts see every request; Administration / Transport see their categories; everyone sees their own. */
    public function scopeVisibleTo(Builder $q, User $u): Builder
    {
        if ($u->hasAnyRole(['super-admin', 'procurement', 'accounts'])) {
            return $q;
        }
        return $q->where(function (Builder $w) use ($u) {
            $w->where('requested_by', $u->id);
            if ($u->can('requests.approve')) {
                $w->orWhereIn('category_id', $u->categories()->pluck('categories.id'));
            }
        });
    }

    /** Requests waiting for *this* person to do something. */
    public function scopeActionableBy(Builder $q, User $u): Builder
    {
        return $q->where(function (Builder $w) use ($u) {
            $any = false;
            if ($u->can('requests.approve')) {
                $w->orWhere(fn ($x) => $x->where('status', 'submitted')->where('requested_by', '!=', $u->id));
                $w->orWhere('status', 'received');
                $w->orWhere(fn ($x) => $x->where('status', 'approved')->where('route', 'stock'));
                $any = true;
            }
            if ($u->can('requests.procure')) {
                $w->orWhere(fn ($x) => $x->where('status', 'approved')->where('route', 'procure'));
                $w->orWhere('status', 'ordered');
                $any = true;
            }
            if (! $any) {
                $w->whereRaw('1 = 0');
            }
        });
    }
}
