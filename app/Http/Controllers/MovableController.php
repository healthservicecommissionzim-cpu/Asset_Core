<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use Illuminate\Http\Request;

class MovableController extends Controller
{
    public function update(Request $r, Asset $asset)
    {
        $this->authorize('update', $asset);
        abort_unless($asset->category->kind === 'movable', 404);

        $v = $r->validate(['min_quantity' => ['nullable', 'integer', 'min:0']]);
        $asset->update(['min_quantity' => $v['min_quantity'] ?? null, 'is_shared_tool' => $r->boolean('is_shared_tool')]);

        return back()->with('status', 'Settings saved.');
    }
}
