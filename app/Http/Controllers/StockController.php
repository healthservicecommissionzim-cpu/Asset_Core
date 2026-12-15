<?php

namespace App\Http\Controllers;

use App\Models\{Asset, StockMovement};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Bulk consumable tracking: receive (in), issue (out) or correct (adjust to a counted figure). */
class StockController extends Controller
{
    public function store(Request $r, Asset $asset)
    {
        $this->authorize('stock', $asset);

        $v = $r->validate([
            'type' => ['required', 'in:in,out,adjust'],
            'quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        if ($v['type'] !== 'adjust' && $v['quantity'] < 1) {
            throw ValidationException::withMessages(['quantity' => 'Enter a quantity of at least 1.']);
        }
        if ($v['type'] === 'adjust' && blank($v['note'] ?? null)) {
            throw ValidationException::withMessages(['note' => 'Give a reason for the stock correction.']);
        }

        DB::transaction(function () use ($asset, $v, $r) {
            $a = Asset::whereKey($asset->id)->lockForUpdate()->firstOrFail();
            $new = match ($v['type']) {
                'in' => $a->quantity + $v['quantity'],
                'out' => $a->quantity - $v['quantity'],
                'adjust' => $v['quantity'],
            };
            if ($new < 0) {
                throw ValidationException::withMessages(['quantity' => "Not enough stock: only {$a->quantity} available."]);
            }

            StockMovement::create([
                'asset_id' => $a->id, 'user_id' => $r->user()->id, 'type' => $v['type'],
                'quantity' => $new - $a->quantity, 'balance_after' => $new, 'note' => $v['note'] ?? null,
            ]);
            $a->forceFill(['quantity' => $new])->save();   // audited
        });

        return back()->with('status', 'Stock updated.');
    }
}
