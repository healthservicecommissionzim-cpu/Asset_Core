<!doctype html>
<html><head><meta charset="utf-8"><title>Asset labels</title>
<style>
  body{font-family:sans-serif;margin:10mm}
  .grid{display:flex;flex-wrap:wrap;gap:4mm}
  .label{width:62mm;border:1px dashed #999;padding:3mm;page-break-inside:avoid;text-align:center}
  .label svg{max-width:100%}
  .tag{font:bold 12px monospace}.nm{font-size:11px;margin-bottom:2mm}
  @media print{.noprint{display:none}}
</style></head>
<body>
<button class="noprint" onclick="window.print()">Print</button>
<div class="grid">
@foreach($assets as $a)
  <div class="label">
    <div class="nm">{{ config('app.name') }} · {{ \Illuminate\Support\Str::limit($a->name, 32) }}</div>
    {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(110)->margin(0)->generate(route('scan.lookup', $a->asset_tag)) !!}
    <div class="tag">{{ $a->asset_tag }}</div>
    {!! (new \Picqer\Barcode\BarcodeGeneratorSVG())->getBarcode($a->asset_tag, \Picqer\Barcode\BarcodeGeneratorSVG::TYPE_CODE_128, 1.2, 28) !!}
  </div>
@endforeach
</div></body></html>
