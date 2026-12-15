<?php

namespace App\Http\Controllers;

use App\Models\{Asset, AssetDocument};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Digital compliance vault. Files live on the private (non-public) disk and are served only after a permission check. */
class DocumentController extends Controller
{
    public function store(Request $r, Asset $asset)
    {
        $this->authorize('documents', $asset);

        $v = $r->validate([
            'type' => ['required', 'in:'.implode(',', array_keys(AssetDocument::TYPES))],
            'title' => ['required', 'string', 'max:150'],
            'expires_on' => ['nullable', 'date'],
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,doc,docx'],
        ]);

        $file = $r->file('file');
        AssetDocument::create([
            'asset_id' => $asset->id,
            'type' => $v['type'],
            'title' => $v['title'],
            'expires_on' => $v['expires_on'] ?? null,
            'path' => Storage::disk('local')->putFile("asset-documents/{$asset->id}", $file),
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getClientMimeType(),
            'size' => $file->getSize(),
            'uploaded_by' => $r->user()->id,
        ]);

        return back()->with('status', 'Document added to the vault.');
    }

    public function download(AssetDocument $document)
    {
        $this->authorize('view', $document->asset);
        return Storage::disk('local')->download($document->path, $document->original_name);
    }

    public function destroy(AssetDocument $document)
    {
        $this->authorize('documents', $document->asset);
        $document->delete(); // soft delete (file kept), recorded in the audit trail
        return back()->with('status', 'Document removed.');
    }
}
