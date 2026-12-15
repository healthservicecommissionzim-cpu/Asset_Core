<?php

namespace App\Http\Controllers;

use App\Models\{Asset, Department, Location, User};
use App\Services\CustodyService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CustodyController extends Controller
{
    private const ASSIGNEES = ['user' => User::class, 'department' => Department::class, 'location' => Location::class, 'asset' => Asset::class];

    public function checkOut(Request $r, Asset $asset, CustodyService $custody)
    {
        $this->authorize('checkout', $asset);

        $v = $r->validate([
            'assignee_type' => ['required', 'in:'.implode(',', array_keys(self::ASSIGNEES))],
            'assignee_id' => ['required', 'integer'],
            'due_at' => ['nullable', 'date', 'after:now'],
            'condition' => ['nullable', 'in:new,good,fair,poor'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($asset->is_shared_tool && empty($v['due_at'])) {
            return back()->withErrors(['due_at' => 'Shared tools must be checked out with a return date.'])->withInput();
        }

        $assignee = (self::ASSIGNEES[$v['assignee_type']])::findOrFail($v['assignee_id']);

        try {
            $custody->checkOut($asset, $assignee, $r->user(), isset($v['due_at']) ? Carbon::parse($v['due_at']) : null, $v['condition'] ?? null, $v['notes'] ?? null);
        } catch (DomainException $e) {
            return back()->withErrors(['custody' => $e->getMessage()]);
        }

        return back()->with('status', 'Asset checked out.');
    }

    public function checkIn(Request $r, Asset $asset, CustodyService $custody)
    {
        $this->authorize('checkout', $asset);

        $v = $r->validate([
            'condition' => ['nullable', 'in:new,good,fair,poor'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $custody->checkIn($asset, $r->user(), $v['condition'] ?? null, $v['notes'] ?? null, $v['location_id'] ?? null);
        } catch (DomainException $e) {
            return back()->withErrors(['custody' => $e->getMessage()]);
        }

        return back()->with('status', 'Asset checked in.');
    }
}
