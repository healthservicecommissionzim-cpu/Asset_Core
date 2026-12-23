<?php

namespace App\Http\Controllers;

use App\Models\{Asset, AuditLog};
use App\Services\BackupService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Data governance: exports, backups, and the archive of deleted assets. */
class DataController extends Controller
{
    public function index(BackupService $backups)
    {
        return view('admin.data', ['backups' => $backups->list(), 'trashed' => Asset::onlyTrashed()->with('category')->latest('deleted_at')->limit(100)->get()]);
    }

    public function backup(BackupService $backups)
    {
        try {
            $name = $backups->run();
        } catch (\Throwable $e) {
            return back()->withErrors(['backup' => $e->getMessage()]);
        }
        return back()->with('status', "Backup {$name} created.");
    }

    public function download(BackupService $backups, string $file)
    {
        $path = $backups->path($file);
        abort_unless($path, 404);
        return Storage::disk('local')->download($path);
    }

    public function export(string $what)
    {
        abort_unless(in_array($what, ['assets', 'audit'], true), 404);

        return response()->streamDownload(function () use ($what) {
            $out = fopen('php://output', 'w');
            if ($what === 'assets') {
                fputcsv($out, ['Tag', 'Name', 'Category', 'Status', 'Branch', 'Department', 'Location', 'Holder', 'Serial', 'Purchase date', 'Purchase cost', 'Quantity', 'Warranty expiry']);
                Asset::with(['category', 'branch', 'department', 'location', 'holder'])->orderBy('asset_tag')->chunk(500, function ($rows) use ($out) {
                    foreach ($rows as $a) {
                        fputcsv($out, [$a->asset_tag, $a->name, $a->category->name, $a->status->label(), $a->branch->name, $a->department?->name, $a->location?->name, $a->holder?->name,
                            $a->serial_number, $a->purchase_date?->toDateString(), $a->purchase_cost, $a->quantity, $a->warranty_expiry?->toDateString()]);
                    }
                });
            } else {
                fputcsv($out, ['Time', 'User', 'Event', 'Record', 'Old', 'New', 'IP']);
                AuditLog::with('user')->orderBy('id')->chunk(1000, function ($rows) use ($out) {
                    foreach ($rows as $l) {
                        fputcsv($out, [$l->created_at, $l->user?->name ?? 'system', $l->event, "{$l->auditable_type} #{$l->auditable_id}", json_encode($l->old_values), json_encode($l->new_values), $l->ip_address]);
                    }
                });
            }
            fclose($out);
        }, "hsc-{$what}-".now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function restore(int $id)
    {
        $asset = Asset::onlyTrashed()->findOrFail($id);
        $asset->restore();
        return back()->with('status', "{$asset->asset_tag} restored.");
    }

    /** Permanent deletion – only possible for assets with no custody, repair or other history. */
    public function purge(Request $r, int $id)
    {
        $asset = Asset::onlyTrashed()->findOrFail($id);
        $r->validate(['confirm_tag' => ['required', 'in:'.$asset->asset_tag]], ['confirm_tag.in' => 'Type the asset tag exactly to confirm.']);

        try {
            $asset->forceDelete();
        } catch (QueryException) {
            return back()->withErrors(['purge' => "{$asset->asset_tag} has custody, repair or other history, so it must be kept (it stays archived)."]);
        }
        return back()->with('status', "{$asset->asset_tag} permanently deleted.");
    }
}
