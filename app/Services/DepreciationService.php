<?php

namespace App\Services;

use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\FuelLog;
use App\Models\WorkOrderCost;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Straight-line and declining-balance depreciation, calculated monthly from the purchase date
 * using the rules set on each asset category. Nothing is stored: values are always derived.
 */
class DepreciationService
{
    /** Double-declining balance. */
    public const DECLINING_FACTOR = 2.0;

    public function isDepreciable(Asset $a): bool
    {
        return $a->purchase_cost !== null
            && $a->purchase_date !== null
            && $a->status !== AssetStatus::Retired
            && (float) $a->purchase_cost >= (float) \App\Support\Settings::get('capitalisation_threshold', config('hsc.capitalisation_threshold'));
    }

    /** Why an asset is left out of the valuation (null if it is included). */
    public function exclusionReason(Asset $a): ?string
    {
        return match (true) {
            $a->status === AssetStatus::Retired => 'Retired or disposed',
            $a->purchase_cost === null || $a->purchase_date === null => 'Missing purchase cost or date',
            (float) $a->purchase_cost < (float) \App\Support\Settings::get('capitalisation_threshold', config('hsc.capitalisation_threshold')) => 'Expensed (below capitalisation threshold)',
            default => null,
        };
    }

    /** Unit cost x quantity. */
    public function totalCost(Asset $a): float
    {
        return round((float) $a->purchase_cost * max(1, (int) $a->quantity), 2);
    }

    public function rules(Asset $a): array
    {
        $c = $a->category;
        return ['method' => $c->depreciation_method, 'life' => max(1, (int) $c->useful_life_years), 'salvage' => (int) $c->salvage_percent];
    }

    public function monthsElapsed(Asset $a, Carbon $asOf): int
    {
        $p = $a->purchase_date;
        $m = ($asOf->year - $p->year) * 12 + ($asOf->month - $p->month) - ($asOf->day < $p->day ? 1 : 0);
        return max(0, $m);
    }

    public function valueAtMonths(float $cost, array $rules, int $months): float
    {
        $salvage = $cost * $rules['salvage'] / 100;

        if ($rules['method'] === 'straight_line') {
            $monthly = ($cost - $salvage) / ($rules['life'] * 12);
            return round($cost - min($cost - $salvage, $monthly * $months), 2);
        }

        $rate = self::DECLINING_FACTOR / $rules['life'];
        return round(max($salvage, $cost * (1 - $rate / 12) ** $months), 2);
    }

    public function bookValue(Asset $a, ?Carbon $asOf = null): float
    {
        return $this->valueAtMonths($this->totalCost($a), $this->rules($a), $this->monthsElapsed($a, $asOf ?? today()));
    }

    public function accumulated(Asset $a, ?Carbon $asOf = null): float
    {
        return round($this->totalCost($a) - $this->bookValue($a, $asOf), 2);
    }

    /** Depreciation charged in a calendar year. */
    public function expenseForYear(Asset $a, int $year): float
    {
        if ($a->purchase_date->year > $year) {
            return 0.0;
        }
        $cost = $this->totalCost($a);
        $rules = $this->rules($a);
        $opening = $a->purchase_date->year === $year ? $cost : $this->valueAtMonths($cost, $rules, $this->monthsElapsed($a, Carbon::create($year - 1, 12, 31)));
        $closing = $this->valueAtMonths($cost, $rules, $this->monthsElapsed($a, Carbon::create($year, 12, 31)));
        return round(max(0, $opening - $closing), 2);
    }

    /** Year-by-year schedule over the useful life (years counted from the purchase date). */
    public function schedule(Asset $a): array
    {
        $cost = $this->totalCost($a);
        $rules = $this->rules($a);
        $elapsed = $this->monthsElapsed($a, today());
        $rows = [];
        for ($y = 1; $y <= $rules['life']; $y++) {
            $open = $this->valueAtMonths($cost, $rules, 12 * ($y - 1));
            $close = $this->valueAtMonths($cost, $rules, 12 * $y);
            $rows[] = ['year' => $a->purchase_date->year + $y - 1, 'opening' => $open, 'expense' => round($open - $close, 2), 'closing' => $close,
                'current' => $elapsed >= 12 * ($y - 1) && $elapsed < 12 * $y];
        }
        return $rows;
    }

    /** Total cost of ownership = purchase + repairs + fuel. */
    public function tco(Asset $a): array
    {
        return $this->tcoFor(collect([$a]))[$a->id];
    }

    /** @return array<int,array{purchase:float,repairs:float,fuel:float,total:float}> keyed by asset id */
    public function tcoFor(Collection $assets): array
    {
        $ids = $assets->pluck('id');
        $repairs = WorkOrderCost::join('work_orders', 'work_orders.id', '=', 'work_order_costs.work_order_id')
            ->whereIn('work_orders.asset_id', $ids)->selectRaw('work_orders.asset_id as asset_id, sum(work_order_costs.amount) as s')->groupBy('work_orders.asset_id')->pluck('s', 'asset_id');
        $fuel = FuelLog::whereIn('asset_id', $ids)->selectRaw('asset_id, sum(total_cost) as s')->groupBy('asset_id')->pluck('s', 'asset_id');

        return $assets->mapWithKeys(function (Asset $a) use ($repairs, $fuel) {
            $p = $a->purchase_cost === null ? 0.0 : $this->totalCost($a);
            $r = round((float) ($repairs[$a->id] ?? 0), 2);
            $f = round((float) ($fuel[$a->id] ?? 0), 2);
            return [$a->id => ['purchase' => $p, 'repairs' => $r, 'fuel' => $f, 'total' => round($p + $r + $f, 2)]];
        })->all();
    }
}
