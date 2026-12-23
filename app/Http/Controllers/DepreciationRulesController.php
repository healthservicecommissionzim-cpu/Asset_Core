<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

/** Super Admin: asset categories and their depreciation rules. */
class DepreciationRulesController extends Controller
{
    private function gate(Request $r): void
    {
        abort_unless($r->user()->can('settings.manage'), 403);
    }

    public function index(Request $r)
    {
        $this->gate($r);
        return view('admin.depreciation', ['categories' => Category::orderBy('name')->get(), 'threshold' => config('hsc.capitalisation_threshold')]);
    }

    public function update(Request $r, Category $category)
    {
        $this->gate($r);
        $category->update($this->rules($r));
        return back()->with('status', "{$category->name}: rules saved. Book values now use them.");
    }

    public function store(Request $r)
    {
        $this->gate($r);
        $v = $r->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'regex:/^[A-Za-z]{2,5}$/', 'unique:categories,code'],
            'kind' => ['required', 'in:vehicle,ict,movable'],
        ]);
        Category::create(['name' => $v['name'], 'code' => strtoupper($v['code']), 'kind' => $v['kind']] + $this->rules($r));
        return back()->with('status', 'Category added.');
    }

    private function rules(Request $r): array
    {
        return $r->validate([
            'depreciation_method' => ['required', 'in:straight_line,declining_balance'],
            'useful_life_years' => ['required', 'integer', 'min:1', 'max:50'],
            'salvage_percent' => ['required', 'integer', 'min:0', 'max:90'],
        ]);
    }
}
