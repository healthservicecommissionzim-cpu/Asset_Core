<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class MaintenancePlan extends Model
{
    use Auditable;

    protected $guarded = [];
    protected $casts = ['last_done_at' => 'date', 'active' => 'boolean'];

    public function asset() { return $this->belongsTo(Asset::class); }
    public function workOrders() { return $this->hasMany(WorkOrder::class, 'plan_id'); }

    /** Current reading of the usage metric (odometer km / engine hours), if the asset has one. */
    public function currentUsage(): ?int
    {
        $v = $this->asset->vehicle;
        return match ($this->usage_unit) { 'km' => $v?->odometer_km, 'hours' => $v?->engine_hours, default => null };
    }

    public function nextDueAt(): ?Carbon
    {
        if ($this->trigger_type !== 'time' || ! $this->interval_days) {
            return null;
        }
        return ($this->last_done_at ?? $this->created_at)->copy()->startOfDay()->addDays($this->interval_days);
    }

    public function nextDueUsage(): ?int
    {
        return $this->trigger_type === 'usage' ? ($this->last_done_usage ?? 0) + (int) $this->interval_usage : null;
    }

    /** ok | due_soon | overdue | inactive  (time: 14 days ahead; usage: last 10% of the interval) */
    public function status(): string
    {
        if (! $this->active) {
            return 'inactive';
        }
        if ($this->trigger_type === 'time') {
            $days = (int) round(today()->diffInDays($this->nextDueAt(), false));
            return $days < 0 ? 'overdue' : ($days <= 14 ? 'due_soon' : 'ok');
        }
        $current = $this->currentUsage();
        if ($current === null) {
            return 'ok';
        }
        $left = $this->nextDueUsage() - $current;
        return $left <= 0 ? 'overdue' : ($left <= max(1, (int) ($this->interval_usage * 0.1)) ? 'due_soon' : 'ok');
    }

    public function dueText(): string
    {
        if ($this->trigger_type === 'time') {
            $days = (int) round(today()->diffInDays($this->nextDueAt(), false));
            return $days < 0 ? 'overdue by '.abs($days).' days' : "due in {$days} days";
        }
        $left = $this->nextDueUsage() - ($this->currentUsage() ?? 0);
        return $left <= 0 ? 'overdue by '.number_format(-$left)." {$this->usage_unit}" : 'due in '.number_format($left)." {$this->usage_unit}";
    }
}
