<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use Illuminate\Http\Request;

/** Parent-child linking: a laptop and its dock / monitor / bag move together. One level deep only. */
class AccessoryController extends Controller
{
    public function attach(Request $r, Asset $asset)
    {
        $this->authorize('ict', $asset);
        $v = $r->validate(['child_tag' => ['required', 'exists:assets,asset_tag']]);
        $child = Asset::where('asset_tag', $v['child_tag'])->firstOrFail();
        $this->authorize('ict', $child);

        $problem = match (true) {
            $child->is($asset) => 'An asset cannot be linked to itself.',
            $asset->parent_id !== null => 'This asset is itself an accessory. Link to the main device instead.',
            $child->parent_id !== null => 'That item is already linked to another device.',
            $child->children()->exists() => 'That item has its own accessories, so it cannot become one.',
            default => null,
        };
        if ($problem) {
            return back()->withErrors(['child_tag' => $problem]);
        }

        $child->update(['parent_id' => $asset->id]);
        return back()->with('status', "{$child->asset_tag} linked to {$asset->asset_tag}.");
    }

    public function detach(Asset $asset, Asset $child)
    {
        $this->authorize('ict', $asset);
        abort_unless($child->parent_id === $asset->id, 404);
        $child->update(['parent_id' => null]);
        return back()->with('status', 'Accessory unlinked.');
    }
}
