<?php

namespace App\Http\Controllers;

use App\Models\ImportBatch;
use App\Services\AssetImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ImportController extends Controller
{
    public function __construct(private AssetImportService $svc) {}

    private function gate(Request $r, ?ImportBatch $b = null): void
    {
        abort_unless($r->user()->can('assets.import'), 403);
        if ($b) {
            abort_unless($b->user_id === $r->user()->id || $r->user()->hasRole('super-admin'), 403);
        }
    }

    public function index(Request $r)
    {
        $this->gate($r);
        $batches = ImportBatch::with('user')->when(! $r->user()->hasRole('super-admin'), fn ($q) => $q->where('user_id', $r->user()->id))->latest()->limit(20)->get();
        return view('imports.index', compact('batches'));
    }

    public function template()
    {
        return response()->streamDownload(function () {
            $o = fopen('php://output', 'w');
            fputcsv($o, ['Asset Tag', 'Name', 'Category', 'Serial Number', 'Vendor', 'Purchase Date', 'Purchase Cost', 'Warranty Expiry', 'Condition', 'Branch', 'Department', 'Location', 'Quantity', 'Assigned To (email)', 'Notes']);
            fputcsv($o, ['', 'HP ProBook 450 G9', 'ICT', '5CD1234ABC', 'HP Zimbabwe', '15/03/2024', '1150.00', '15/03/2027', 'good', 'HQ', 'IT', 'HQ Campus > Block A > Room 12', '1', 'staff@example.org', '']);
            fputcsv($o, ['', 'Office desk', 'MOV', '', '', '01/02/2022', '120', '', 'good', 'HQ', '', '', '15', '', 'Bought in bulk']);
            fclose($o);
        }, 'asset-import-template.csv', ['Content-Type' => 'text/csv']);
    }

    public function store(Request $r)
    {
        $this->gate($r);
        $r->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:5120']]);
        $file = $r->file('file');
        $path = $file->store('imports');

        try {
            $this->svc->parseCsv(Storage::disk('local')->path($path));
        } catch (RuntimeException $e) {
            Storage::disk('local')->delete($path);
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        $batch = ImportBatch::create(['user_id' => $r->user()->id, 'filename' => $file->getClientOriginalName(), 'path' => $path]);
        return redirect()->route('imports.mapping', $batch);
    }

    public function mapping(Request $r, ImportBatch $batch)
    {
        $this->gate($r, $batch);
        abort_unless(in_array($batch->status, ['uploaded', 'previewed'], true), 409);
        [$headers, $rows] = $this->svc->parseCsv(Storage::disk('local')->path($batch->path));

        return view('imports.mapping', [
            'batch' => $batch, 'headers' => $headers, 'sample' => array_slice($rows, 0, 3), 'total' => count($rows),
            'map' => $batch->mapping ?? $this->svc->autoMap($headers),
        ]);
    }

    /** Check every row. Nothing is written. */
    public function preview(Request $r, ImportBatch $batch)
    {
        $this->gate($r, $batch);
        abort_unless(in_array($batch->status, ['uploaded', 'previewed'], true), 409);
        [$headers, $rows] = $this->svc->parseCsv(Storage::disk('local')->path($batch->path));

        $map = [];
        foreach (array_keys(AssetImportService::FIELDS) as $f) {
            $i = $r->input("map.{$f}");
            if ($i !== null && $i !== '' && isset($headers[(int) $i])) {
                $map[$f] = (int) $i;
            }
        }
        $missing = array_diff(AssetImportService::REQUIRED, array_keys($map));
        if ($missing) {
            $batch->update(['mapping' => $map]);
            return redirect()->route('imports.mapping', $batch)->withErrors(['map' => 'Choose a column for: '.implode(', ', array_map(fn ($f) => AssetImportService::FIELDS[$f], $missing)).'.']);
        }

        $options = ['create_vendors' => $r->boolean('create_vendors')];
        $results = $this->svc->validate($rows, $map, $r->user(), $options);
        $valid = collect($results)->where('errors', [])->count();
        $batch->update(['status' => 'previewed', 'mapping' => $map, 'options' => $options, 'total_rows' => count($rows), 'valid_rows' => $valid, 'error_rows' => count($rows) - $valid]);

        return view('imports.preview', ['batch' => $batch, 'results' => $results, 'shown' => array_slice($results, 0, 300), 'warnRows' => collect($results)->filter(fn ($x) => $x['warnings'] && ! $x['errors'])->count()]);
    }

    public function commit(Request $r, ImportBatch $batch)
    {
        $this->gate($r, $batch);
        abort_unless($batch->status === 'previewed' && $batch->mapping, 409, 'Check the file first.');
        [, $rows] = $this->svc->parseCsv(Storage::disk('local')->path($batch->path));

        $opts = $batch->options ?? [];
        $results = $this->svc->validate($rows, $batch->mapping, $r->user(), $opts);   // checked again: the register may have changed since the preview
        if (collect($results)->where('errors', [])->isEmpty()) {
            return redirect()->route('imports.mapping', $batch)->withErrors(['map' => 'No valid rows to import.']);
        }

        $out = $this->svc->commit($batch, $results, $r->user(), ! empty($opts['create_vendors']));
        $batch->update(['status' => 'committed', 'created_count' => $out['created'], 'error_rows' => $out['skipped'], 'valid_rows' => $out['created']]);

        return redirect()->route('imports.show', $batch)->with('status', "Imported {$out['created']} asset(s). {$out['skipped']} row(s) were skipped.");
    }

    public function show(Request $r, ImportBatch $batch)
    {
        $this->gate($r, $batch);
        return view('imports.show', ['batch' => $batch->load('user'), 'assets' => $batch->assets()->with('category')->orderBy('id')->limit(100)->get()]);
    }

    public function undo(Request $r, ImportBatch $batch)
    {
        $this->gate($r, $batch);
        abort_unless($batch->status === 'committed', 409);
        $out = $this->svc->undo($batch);
        return back()->with('status', "Undone: {$out['removed']} asset(s) archived".($out['kept'] ? ", {$out['kept']} kept because they already have history" : '').'.');
    }

    /** Rows that were not imported, with the reason, so they can be fixed and re-uploaded. */
    public function errors(Request $r, ImportBatch $batch)
    {
        $this->gate($r, $batch);
        abort_unless($batch->mapping, 404);
        [$headers, $rows] = $this->svc->parseCsv(Storage::disk('local')->path($batch->path));
        $results = $this->svc->validate($rows, $batch->mapping, $r->user(), $batch->options ?? []);

        return response()->streamDownload(function () use ($results, $rows, $headers) {
            $o = fopen('php://output', 'w');
            fputcsv($o, array_merge(['Problem'], $headers));
            foreach ($results as $i => $res) {
                if ($res['errors']) {
                    fputcsv($o, array_merge([implode(' | ', $res['errors'])], $rows[$i]));
                }
            }
            fclose($o);
        }, 'rows-to-fix.csv', ['Content-Type' => 'text/csv']);
    }
}
