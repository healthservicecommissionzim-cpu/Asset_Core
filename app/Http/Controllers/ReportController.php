<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Services\DepreciationService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    public function __construct(private DepreciationService $dep) {}

    private function gate(Request $r): void
    {
        abort_unless($r->user()->can('reports.view'), 403);
    }

    /** Asset valuation (balance-sheet view): cost, accumulated depreciation, net book value, year expense. */
    public function valuation(Request $r)
    {
        $this->gate($r);
        $v = $r->validate(['as_of' => ['nullable', 'date'], 'group' => ['nullable', 'in:category,branch,department']]);
        $asOf = Carbon::parse($v['as_of'] ?? today());
        $group = $v['group'] ?? 'category';

        $rows = [];
        $excluded = [];
        foreach (Asset::visibleTo($r->user())->with(['category', 'branch', 'department'])->get() as $a) {
            if ($reason = $this->dep->exclusionReason($a)) {
                $excluded[$reason] = ($excluded[$reason] ?? 0) + 1;
                continue;
            }
            if ($a->purchase_date->gt($asOf)) {
                continue;
            }
            $key = match ($group) { 'branch' => $a->branch->name, 'department' => $a->department?->name ?? 'Unassigned', default => $a->category->name };
            $row = &$rows[$key];
            $row ??= ['count' => 0, 'cost' => 0.0, 'accumulated' => 0.0, 'book' => 0.0, 'expense' => 0.0];
            $row['count'] += max(1, $a->quantity);
            $row['cost'] += $this->dep->totalCost($a);
            $row['accumulated'] += $this->dep->accumulated($a, $asOf);
            $row['book'] += $this->dep->bookValue($a, $asOf);
            $row['expense'] += $this->dep->expenseForYear($a, $asOf->year);
            unset($row);
        }
        ksort($rows);

        if ($r->query('export') === 'csv') {
            return $this->csv("valuation-{$asOf->toDateString()}.csv",
                [ucfirst($group), 'Items', 'Cost', 'Accumulated depreciation', 'Net book value', "Depreciation expense {$asOf->year}"],
                collect($rows)->map(fn ($x, $k) => [$k, $x['count'], ...array_map(fn ($n) => number_format($n, 2, '.', ''), [$x['cost'], $x['accumulated'], $x['book'], $x['expense']])])->values()->all());
        }

        return view('reports.valuation', compact('rows', 'excluded', 'asOf', 'group'));
    }

    /** Total cost of ownership per asset. */
    public function tco(Request $r)
    {
        $this->gate($r);
        $assets = Asset::visibleTo($r->user())->with('category')->whereNotNull('purchase_cost')->get();
        $tco = $this->dep->tcoFor($assets);
        $rows = $assets->map(fn (Asset $a) => ['asset' => $a] + $tco[$a->id])->sortByDesc('total')->values();

        if ($r->query('export') === 'csv') {
            return $this->csv('total-cost-of-ownership.csv', ['Tag', 'Asset', 'Category', 'Purchase', 'Repairs', 'Fuel', 'Total cost of ownership'],
                $rows->map(fn ($x) => [$x['asset']->asset_tag, $x['asset']->name, $x['asset']->category->name, ...array_map(fn ($n) => number_format($n, 2, '.', ''), [$x['purchase'], $x['repairs'], $x['fuel'], $x['total']])])->all());
        }

        return view('reports.tco', ['rows' => $rows->take(200), 'total' => $rows->count()]);
    }

    private function csv(string $name, array $head, array $lines)
    {
        return response()->streamDownload(function () use ($head, $lines) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $head);
            foreach ($lines as $l) {
                fputcsv($out, $l);
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv']);
    }
}
