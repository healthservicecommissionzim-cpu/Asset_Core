<?php

namespace App\Services;

use App\Models\{Asset, AssetAssignment, Branch, Category, Department, ImportBatch, Location, User, Vendor};
use DateTime;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use SplFileObject;

/**
 * Bulk import of an existing asset register from CSV. Three safe steps: map the columns, check every row
 * (nothing is written), then import the valid rows. A batch can be undone afterwards.
 */
class AssetImportService
{
    public const MAX_ROWS = 5000;

    /** field => label. Required fields are marked in REQUIRED. */
    public const FIELDS = [
        'asset_tag' => 'Asset tag (blank = generate)', 'name' => 'Name', 'category' => 'Category', 'branch' => 'Branch', 'department' => 'Department', 'location' => 'Location',
        'serial_number' => 'Serial number / VIN', 'vendor' => 'Vendor / supplier', 'purchase_date' => 'Purchase date', 'purchase_cost' => 'Purchase cost (per unit)', 'currency' => 'Currency',
        'warranty_expiry' => 'Warranty expiry', 'condition' => 'Condition', 'quantity' => 'Quantity', 'status' => 'Status', 'assigned_to_email' => 'Assigned to (email)', 'description' => 'Description', 'notes' => 'Notes',
        'registration_plate' => 'Vehicle: registration plate', 'fuel_type' => 'Vehicle: fuel type', 'odometer_km' => 'Vehicle: odometer (km)', 'insurance_expiry' => 'Vehicle: insurance expiry', 'road_licence_expiry' => 'Vehicle: road licence expiry',
        'hostname' => 'ICT: hostname', 'mac_address' => 'ICT: MAC address', 'ip_address' => 'ICT: IP address', 'os' => 'ICT: operating system', 'cpu' => 'ICT: CPU', 'ram_gb' => 'ICT: RAM (GB)', 'storage_gb' => 'ICT: storage (GB)',
        'min_quantity' => 'Movable: reorder level',
    ];
    public const REQUIRED = ['name', 'category', 'branch'];

    private const ALIASES = [
        'asset_tag' => ['tag', 'assettag', 'assetnumber', 'assetno', 'assetid', 'tagnumber', 'barcode'],
        'name' => ['name', 'assetname', 'item', 'itemname', 'itemdescription', 'assetdescription', 'title'],
        'category' => ['category', 'assetcategory', 'type', 'assettype', 'class', 'group'],
        'branch' => ['branch', 'site', 'station', 'office', 'facility'],
        'department' => ['department', 'dept', 'unit', 'section'],
        'location' => ['location', 'room', 'building', 'area'],
        'serial_number' => ['serial', 'serialno', 'serialnumber', 'sn', 'vin', 'chassisnumber', 'chassisno'],
        'vendor' => ['vendor', 'supplier', 'suppliername'],
        'purchase_date' => ['purchasedate', 'dateofpurchase', 'datepurchased', 'acquisitiondate', 'dateacquired', 'acquired', 'datebought'],
        'purchase_cost' => ['cost', 'purchasecost', 'price', 'purchaseprice', 'value', 'amount', 'unitcost'],
        'currency' => ['currency'],
        'warranty_expiry' => ['warranty', 'warrantyexpiry', 'warrantyexpirydate', 'warrantyenddate'],
        'condition' => ['condition', 'assetcondition', 'state'],
        'quantity' => ['quantity', 'qty', 'units', 'count', 'number'],
        'status' => ['status', 'assetstatus'],
        'assigned_to_email' => ['assignedto', 'assignedtoemail', 'custodian', 'custodianemail', 'holder', 'user', 'useremail', 'employeeemail'],
        'description' => ['description', 'details'],
        'notes' => ['notes', 'remarks', 'comments', 'comment'],
        'registration_plate' => ['registration', 'registrationnumber', 'regnumber', 'regno', 'plate', 'numberplate'],
        'fuel_type' => ['fuel', 'fueltype'],
        'odometer_km' => ['odometer', 'mileage', 'km', 'odometerkm'],
        'insurance_expiry' => ['insuranceexpiry', 'insuranceexpirydate', 'insurancedue'],
        'road_licence_expiry' => ['licenceexpiry', 'licenseexpiry', 'roadlicenceexpiry', 'roadlicenseexpiry', 'roadlicence', 'roadlicense'],
        'hostname' => ['hostname', 'computername', 'devicename'],
        'mac_address' => ['mac', 'macaddress'],
        'ip_address' => ['ip', 'ipaddress'],
        'os' => ['os', 'operatingsystem'],
        'cpu' => ['cpu', 'processor'],
        'ram_gb' => ['ram', 'ramgb', 'memory', 'memorygb'],
        'storage_gb' => ['storage', 'storagegb', 'disk', 'harddisk', 'diskgb'],
        'min_quantity' => ['reorderlevel', 'minquantity', 'minimumstock', 'minstock'],
    ];

    private const STATUSES = ['in_stock', 'in_maintenance', 'missing', 'retired'];

    public static function norm(string $header): string
    {
        return preg_replace('/[^a-z0-9]/', '', mb_strtolower($header));
    }

    /** @return array{0:array<int,string>,1:array<int,array<int,string>>} headers, rows (rows are lists of cell values) */
    public function parseCsv(string $path): array
    {
        $first = (string) fgets(fopen($path, 'r'));
        $delim = collect([',' => substr_count($first, ','), ';' => substr_count($first, ';'), "\t" => substr_count($first, "\t")])->sortDesc()->keys()->first();

        $f = new SplFileObject($path);
        $f->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::READ_AHEAD | SplFileObject::DROP_NEW_LINE);
        $f->setCsvControl($delim);

        $headers = null;
        $rows = [];
        foreach ($f as $r) {
            if (! is_array($r) || (count($r) === 1 && trim((string) $r[0]) === '')) {
                continue;
            }
            $r = array_map(fn ($c) => trim((string) $c), $r);
            if ($headers === null) {
                $r[0] = preg_replace('/^\xEF\xBB\xBF/', '', $r[0]);   // Excel's byte-order mark
                $headers = $r;
                continue;
            }
            $rows[] = $r;
            if (count($rows) > self::MAX_ROWS) {
                throw new RuntimeException('This file has more than '.self::MAX_ROWS.' rows. Split it into smaller files.');
            }
        }
        if (! $headers) {
            throw new RuntimeException('The file is empty.');
        }
        return [$headers, $rows];
    }

    /** @return array<string,int> field => column index */
    public function autoMap(array $headers): array
    {
        $map = [];
        $byNorm = [];
        foreach ($headers as $i => $h) {
            $byNorm[self::norm($h)] ??= $i;
        }
        foreach (self::ALIASES as $field => $aliases) {
            foreach (array_merge([self::norm($field)], $aliases) as $a) {
                if (isset($byNorm[$a]) && ! in_array($byNorm[$a], $map, true)) {
                    $map[$field] = $byNorm[$a];
                    break;
                }
            }
        }
        return $map;
    }

    // ------------------------------------------------------------------ validation (writes nothing)
    /** @return array<int,array{line:int,errors:array,warnings:array,data:array,name:string,tag:string}> */
    public function validate(array $rows, array $mapping, User $by, array $options = []): array
    {
        $ctx = $this->context();
        $seenTags = $seenSerials = [];
        $out = [];

        foreach ($rows as $i => $row) {
            $line = $i + 2;
            $errors = $warnings = [];
            $d = [];
            $g = fn (string $f) => isset($mapping[$f]) ? trim((string) ($row[$mapping[$f]] ?? '')) : '';

            $name = $g('name');
            if ($name === '') $errors[] = 'Name is missing.';
            elseif (mb_strlen($name) > 255) $errors[] = 'Name is longer than 255 characters.';
            $d['name'] = $name;

            $cat = null;
            if (($raw = $g('category')) === '') {
                $errors[] = 'Category is missing.';
            } elseif (! ($cat = $ctx['categories'][mb_strtolower($raw)] ?? null)) {
                $errors[] = "Category '{$raw}' was not found.";
            } elseif (! $by->canManageCategory($cat->id)) {
                $errors[] = "You do not have access to the '{$cat->name}' category.";
                $cat = null;
            }
            $d['category_id'] = $cat?->id;

            $branch = null;
            if (($raw = $g('branch')) === '') $errors[] = 'Branch is missing.';
            elseif (! ($branch = $ctx['branches'][mb_strtolower($raw)] ?? null)) $errors[] = "Branch '{$raw}' was not found.";
            $d['branch_id'] = $branch?->id;

            $d['department_id'] = null;
            if (($raw = $g('department')) !== '') {
                if ($dep = $ctx['departments'][mb_strtolower($raw)] ?? null) $d['department_id'] = $dep->id;
                else $errors[] = "Department '{$raw}' was not found.";
            }

            $d['location_id'] = null;
            if (($raw = $g('location')) !== '') {
                $key = mb_strtolower(preg_replace('/\s*>\s*/', ' > ', $raw));
                if (str_contains($key, '>')) {
                    $loc = $ctx['locPath'][$key] ?? null;
                } else {
                    $cands = $ctx['locName'][$key] ?? [];
                    if ($branch) $cands = array_values(array_filter($cands, fn ($l) => $l->branch_id === $branch->id));
                    if (count($cands) > 1) { $errors[] = "Location '{$raw}' matches more than one place. Use the full path, e.g. Site > Building > Room."; $loc = null; }
                    else $loc = $cands[0] ?? null;
                }
                if (! $loc && ! collect($errors)->contains(fn ($e) => str_starts_with($e, "Location '"))) $errors[] = "Location '{$raw}' was not found.";
                elseif ($loc && $branch && $loc->branch_id !== $branch->id) $errors[] = "Location '{$raw}' belongs to a different branch.";
                $d['location_id'] = $loc?->id;
            }

            // tag
            $tag = $g('asset_tag');
            $d['asset_tag'] = $tag !== '' ? $tag : null;
            if ($tag !== '') {
                $k = mb_strtolower($tag);
                if (mb_strlen($tag) > 100) $errors[] = 'Asset tag is too long.';
                elseif (isset($ctx['tags'][$k])) $errors[] = "Asset tag '{$tag}' already exists in the system.";
                elseif (isset($seenTags[$k])) $errors[] = "Asset tag '{$tag}' is repeated in this file (first on line {$seenTags[$k]}).";
                else $seenTags[$k] = $line;
            }

            // serial
            $serial = $g('serial_number');
            $d['serial_number'] = $serial !== '' ? $serial : null;
            if ($serial !== '' && $cat) {
                $k = $cat->id.'|'.mb_strtolower($serial);
                if (isset($ctx['serials'][$k]) || isset($seenSerials[$k])) $warnings[] = "Serial number '{$serial}' is already used by another {$cat->name} item.";
                $seenSerials[$k] = $line;
            }

            // dates & money
            $d['purchase_date'] = $this->dateField($g('purchase_date'), 'Purchase date', $errors);
            if ($d['purchase_date'] && $d['purchase_date'] > now()->addDay()->toDateString()) $errors[] = 'Purchase date is in the future.';
            $d['warranty_expiry'] = $this->dateField($g('warranty_expiry'), 'Warranty expiry', $errors);
            if ($d['warranty_expiry'] && $d['purchase_date'] && $d['warranty_expiry'] < $d['purchase_date']) $warnings[] = 'Warranty expires before the purchase date.';

            $d['purchase_cost'] = null;
            if (($raw = $g('purchase_cost')) !== '') {
                if (preg_match('/,\d{1,2}$/', $raw)) $errors[] = "Cost '{$raw}' uses a comma for decimals. Use a full stop (1250.50).";
                elseif (($m = $this->money($raw)) === null) $errors[] = "Cost '{$raw}' is not a valid amount.";
                else $d['purchase_cost'] = $m;
            }
            $cur = strtoupper($g('currency'));
            if ($cur !== '' && ! preg_match('/^[A-Z]{3}$/', $cur)) { $errors[] = "Currency '{$cur}' must be a 3-letter code such as USD."; $cur = ''; }
            $d['currency'] = $cur ?: 'USD';

            $d['quantity'] = 1;
            if (($raw = $g('quantity')) !== '') {
                if (! ctype_digit($raw) || (int) $raw < 1 || (int) $raw > 1000000) $errors[] = "Quantity '{$raw}' must be a whole number of 1 or more.";
                else $d['quantity'] = (int) $raw;
            }

            $d['condition'] = null;
            if (($raw = $g('condition')) !== '') {
                if (in_array($c = mb_strtolower($raw), ['new', 'good', 'fair', 'poor'], true)) $d['condition'] = $c;
                else $errors[] = "Condition '{$raw}' must be new, good, fair or poor.";
            }

            // status / assignment
            $d['status'] = 'in_stock';
            $d['assigned_user_id'] = null;
            if (($raw = $g('status')) !== '') {
                $s = str_replace([' ', '-', '/'], '_', mb_strtolower($raw));
                if (in_array($s, self::STATUSES, true)) $d['status'] = $s;
                elseif ($s === 'deployed') $errors[] = "Status 'deployed' is set by filling in the 'assigned to' column with the person's email.";
                else $errors[] = "Status '{$raw}' must be one of: in stock, in maintenance, missing, retired.";
            }
            if (($raw = $g('assigned_to_email')) !== '') {
                if (! ($uid = $ctx['users'][mb_strtolower($raw)] ?? null)) $errors[] = "No user with email '{$raw}'. Add them under Users first.";
                else {
                    $d['assigned_user_id'] = $uid;
                    if ($d['status'] !== 'in_stock') $warnings[] = 'Status is ignored because the item is assigned to a person.';
                    $d['status'] = 'deployed';
                }
            }

            // vendor
            $d['vendor'] = $g('vendor') ?: null;
            $d['vendor_id'] = null;
            if ($d['vendor']) {
                if ($vid = $ctx['vendors'][mb_strtolower($d['vendor'])] ?? null) $d['vendor_id'] = $vid;
                elseif (! empty($options['create_vendors'])) $warnings[] = "Vendor '{$d['vendor']}' will be created.";
                else $warnings[] = "Vendor '{$d['vendor']}' was not found and will be left blank.";
            }
            $d['description'] = $g('description') ?: null;
            $d['notes'] = $g('notes') ?: null;

            // kind-specific details
            $kind = $cat?->kind;
            $d['min_quantity'] = null;
            $veh = array_filter(['registration_plate' => $g('registration_plate'), 'fuel_type' => strtolower($g('fuel_type')), 'odometer_km' => $g('odometer_km'),
                'insurance_expiry' => $g('insurance_expiry'), 'road_licence_expiry' => $g('road_licence_expiry')], fn ($v) => $v !== '');
            $ict = array_filter(['hostname' => $g('hostname'), 'mac_address' => $g('mac_address'), 'ip_address' => $g('ip_address'), 'os' => $g('os'), 'cpu' => $g('cpu'),
                'ram_gb' => $g('ram_gb'), 'storage_gb' => $g('storage_gb')], fn ($v) => $v !== '');
            $d['vehicle'] = $d['ict'] = [];

            if ($veh && $kind !== 'vehicle') { if ($cat) $warnings[] = 'Vehicle columns are ignored for a non-vehicle category.'; }
            elseif ($veh) {
                if (isset($veh['fuel_type']) && ! in_array($veh['fuel_type'], ['petrol', 'diesel', 'hybrid', 'electric'], true)) $errors[] = "Fuel type '{$veh['fuel_type']}' must be petrol, diesel, hybrid or electric.";
                if (isset($veh['odometer_km'])) { if (! ctype_digit($veh['odometer_km'])) $errors[] = 'Odometer must be a whole number of km.'; else $veh['odometer_km'] = (int) $veh['odometer_km']; }
                foreach (['insurance_expiry', 'road_licence_expiry'] as $f) if (isset($veh[$f])) $veh[$f] = $this->dateField($veh[$f], ucfirst(str_replace('_', ' ', $f)), $errors);
                $d['vehicle'] = $veh;
            }
            if ($ict && $kind !== 'ict') { if ($cat) $warnings[] = 'ICT columns are ignored for a non-ICT category.'; }
            elseif ($ict) {
                if (isset($ict['mac_address'])) { if (! preg_match('/^([0-9A-Fa-f]{2}[:-]){5}[0-9A-Fa-f]{2}$/', $ict['mac_address'])) $errors[] = 'MAC address must look like AA:BB:CC:DD:EE:FF.'; else $ict['mac_address'] = strtoupper(str_replace('-', ':', $ict['mac_address'])); }
                if (isset($ict['ip_address']) && ! filter_var($ict['ip_address'], FILTER_VALIDATE_IP)) $errors[] = 'IP address is not valid.';
                foreach (['ram_gb', 'storage_gb'] as $f) if (isset($ict[$f])) { if (! ctype_digit($ict[$f])) $errors[] = ucfirst(str_replace('_', ' ', $f)).' must be a whole number.'; else $ict[$f] = (int) $ict[$f]; }
                $d['ict'] = $ict;
            }
            if (($raw = $g('min_quantity')) !== '') {
                if ($kind !== 'movable') { if ($cat) $warnings[] = 'Reorder level is ignored for a non-movable category.'; }
                elseif (! ctype_digit($raw)) $errors[] = 'Reorder level must be a whole number.';
                else $d['min_quantity'] = (int) $raw;
            }

            $out[] = ['line' => $line, 'errors' => $errors, 'warnings' => $warnings, 'data' => $d, 'name' => $name, 'tag' => $tag];
        }
        return $out;
    }

    // ------------------------------------------------------------------ commit
    /** Imports every valid row. @return array{created:int,skipped:int} */
    public function commit(ImportBatch $batch, array $results, User $by, bool $createVendors): array
    {
        $created = 0;
        DB::transaction(function () use ($batch, $results, $by, $createVendors, &$created) {
            foreach ($results as $res) {
                if ($res['errors']) {
                    continue;
                }
                $d = $res['data'];
                if (! $d['vendor_id'] && $d['vendor'] && $createVendors) {
                    $d['vendor_id'] = Vendor::firstOrCreate(['name' => $d['vendor']])->id;
                }

                $asset = new Asset(collect($d)->only(['name', 'category_id', 'serial_number', 'vendor_id', 'purchase_date', 'purchase_cost', 'currency', 'warranty_expiry', 'condition',
                    'branch_id', 'department_id', 'location_id', 'quantity', 'description', 'notes', 'min_quantity'])->all());
                if ($d['asset_tag']) {
                    $asset->asset_tag = $d['asset_tag'];
                }
                $asset->import_batch_id = $batch->id;
                $asset->forceFill(['status' => $d['status']]);
                if ($d['assigned_user_id']) {
                    $asset->forceFill(['holder_type' => 'user', 'holder_id' => $d['assigned_user_id']]);
                }
                $asset->save();

                if ($d['vehicle']) $asset->vehicle()->create($d['vehicle'] + ['odometer_updated_at' => now()]);
                if ($d['ict']) $asset->ict()->create($d['ict']);
                if ($d['assigned_user_id']) {
                    AssetAssignment::create(['asset_id' => $asset->id, 'assignee_type' => 'user', 'assignee_id' => $d['assigned_user_id'], 'checked_out_by' => $by->id,
                        'checked_out_at' => now(), 'condition_out' => $d['condition'], 'requires_ack' => false, 'notes' => "Imported from batch #{$batch->id}"]);
                }
                $created++;
            }
        });

        return ['created' => $created, 'skipped' => count($results) - $created];
    }

    /** Soft-deletes the batch's assets that have no history of their own. @return array{removed:int,kept:int} */
    public function undo(ImportBatch $batch): array
    {
        $removed = $kept = 0;
        DB::transaction(function () use ($batch, &$removed, &$kept) {
            foreach ($batch->assets()->get() as $a) {
                $extraAssignments = $a->assignments()->where(fn ($q) => $q->whereNull('notes')->orWhere('notes', 'not like', "Imported from batch #{$batch->id}%"))->count();
                $hasHistory = $extraAssignments > 0 || $a->workOrders()->exists() || $a->stockMovements()->exists() || $a->trips()->exists() || $a->fuelLogs()->exists()
                    || $a->dataWipes()->exists() || \App\Models\AuditItem::where('asset_id', $a->id)->exists();
                if ($hasHistory) {
                    $kept++;
                    continue;
                }
                $a->assignments()->where('notes', "Imported from batch #{$batch->id}")->delete();
                $a->delete();   // archived (soft delete), recorded in the audit trail
                $removed++;
            }
            $batch->update(['status' => 'undone']);
        });
        return ['removed' => $removed, 'kept' => $kept];
    }

    // ------------------------------------------------------------------ helpers
    private function dateField(string $raw, string $label, array &$errors): ?string
    {
        if ($raw === '') {
            return null;
        }
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'j M Y', 'j F Y', 'Y/m/d'] as $fmt) {
            $dt = DateTime::createFromFormat('!'.$fmt, $raw);
            $e = DateTime::getLastErrors();
            if ($dt && (! $e || ($e['warning_count'] === 0 && $e['error_count'] === 0))) {
                return $dt->format('Y-m-d');
            }
        }
        $errors[] = "{$label} '{$raw}' is not a date. Use 2025-03-31 or 31/03/2025.";
        return null;
    }

    private function money(string $raw): ?float
    {
        $c = preg_replace('/[^0-9.\-]/', '', str_replace(',', '', $raw));
        return ($c === '' || ! is_numeric($c) || (float) $c < 0) ? null : round((float) $c, 2);
    }

    private function context(): array
    {
        $both = function ($models) {
            $m = [];
            foreach ($models as $x) {
                $m[mb_strtolower($x->name)] = $x;
                $m[mb_strtolower($x->code)] = $x;
            }
            return $m;
        };

        $locs = Location::all();
        $byId = $locs->keyBy('id');
        $path = function ($l) use (&$path, $byId) {
            return $l->parent_id && isset($byId[$l->parent_id]) ? $path($byId[$l->parent_id]).' > '.$l->name : $l->name;
        };
        $locPath = $locName = [];
        foreach ($locs as $l) {
            $locPath[mb_strtolower($path($l))] = $l;
            $locName[mb_strtolower($l->name)][] = $l;
        }

        return [
            'categories' => $both(Category::all()), 'branches' => $both(Branch::all()), 'departments' => $both(Department::all()),
            'locPath' => $locPath, 'locName' => $locName,
            'vendors' => Vendor::pluck('id', 'name')->mapWithKeys(fn ($id, $n) => [mb_strtolower($n) => $id])->all(),
            'users' => User::pluck('id', 'email')->mapWithKeys(fn ($id, $e) => [mb_strtolower($e) => $id])->all(),
            'tags' => Asset::withTrashed()->pluck('asset_tag')->mapWithKeys(fn ($t) => [mb_strtolower($t) => true])->all(),
            'serials' => Asset::whereNotNull('serial_number')->get(['category_id', 'serial_number'])->mapWithKeys(fn ($a) => [$a->category_id.'|'.mb_strtolower($a->serial_number) => true])->all(),
        ];
    }
}
