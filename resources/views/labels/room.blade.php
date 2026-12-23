<!doctype html>
<html><head><meta charset="utf-8"><title>Room label</title>
<style>body{font-family:sans-serif;margin:10mm}.label{width:80mm;border:1px dashed #999;padding:5mm;text-align:center}.n{font-weight:bold;font-size:16px;margin-bottom:3mm}@media print{.noprint{display:none}}</style></head>
<body><button class="noprint" onclick="window.print()">Print</button>
<div class="label"><div class="n">{{ config('app.name') }}</div>
  {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(180)->margin(0)->generate(route('audits.start', $location)) !!}
  <div class="n" style="margin-top:3mm">{{ $location->path }}</div><div>Scan to start the room audit</div></div></body></html>
