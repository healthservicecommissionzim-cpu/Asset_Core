<?php

namespace App\Models;

use App\Enums\AssetStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Asset extends Model
{
    use Auditable, SoftDeletes;

    protected $guarded = ['asset_tag', 'status', 'holder_type', 'holder_id'];

    protected $casts = [
        'status' => AssetStatus::class,
        'purchase_date' => 'date',
        'warranty_start' => 'date',
        'warranty_expiry' => 'date',
        'purchase_cost' => 'decimal:2',
        'is_shared_tool' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Asset $a) {
            $a->asset_tag ??= Category::findOrFail($a->category_id)->nextTag();
            $a->status ??= AssetStatus::InStock;
        });
    }

    public function category() { return $this->belongsTo(Category::class); }
    public function vendor() { return $this->belongsTo(Vendor::class); }
    public function branch() { return $this->belongsTo(Branch::class); }
    public function department() { return $this->belongsTo(Department::class); }
    public function location() { return $this->belongsTo(Location::class); }
    public function parent() { return $this->belongsTo(self::class, 'parent_id'); }
    public function children() { return $this->hasMany(self::class, 'parent_id'); }
    public function holder() { return $this->morphTo(); }
    public function assignments() { return $this->hasMany(AssetAssignment::class)->latest('checked_out_at'); }

    public function vehicle() { return $this->hasOne(VehicleDetail::class); }
    public function trips() { return $this->hasMany(VehicleTrip::class); }
    public function fuelLogs() { return $this->hasMany(FuelLog::class); }
    public function incidents() { return $this->hasMany(VehicleIncident::class); }
    public function documents() { return $this->hasMany(AssetDocument::class)->latest(); }

    public function stockMovements() { return $this->hasMany(StockMovement::class)->latest('id'); }
    public function isLowStock(): bool { return $this->min_quantity !== null && $this->quantity <= $this->min_quantity; }
    public function maintenancePlans() { return $this->hasMany(MaintenancePlan::class); }
    public function workOrders() { return $this->hasMany(WorkOrder::class)->latest('reported_at'); }
    public function ict() { return $this->hasOne(IctDetail::class); }
    public function licenseSeats() { return $this->hasMany(LicenseSeat::class); }
    public function dataWipes() { return $this->hasMany(DataWipeCheck::class); }

    public function openAssignment()
    {
        return $this->hasOne(AssetAssignment::class)->whereNull('checked_in_at')->latestOfMany('checked_out_at');
    }

    /**
     * Visibility = Role tier x Category/Branch scope (spec section 4).
     */
    public function scopeVisibleTo(Builder $q, User $u): Builder
    {
        if ($u->hasAnyRole(['super-admin', 'accounts', 'procurement'])) {
            return $q; // read access to the whole register
        }

        return $q->where(function (Builder $w) use ($u) {
            if ($u->hasAnyRole(['administration', 'transport-officer'])) {
                $cats = $u->categories()->pluck('categories.id');
                $w->orWhere(function (Builder $x) use ($u, $cats) {
                    $x->whereIn('category_id', $cats);
                    if ($u->branch_id) {
                        $x->where('branch_id', $u->branch_id);
                    }
                });
            }

            // Everyone: items currently assigned to them (self-service)
            $w->orWhere(fn (Builder $x) => $x->where('holder_type', 'user')->where('holder_id', $u->id));
        });
    }
}
