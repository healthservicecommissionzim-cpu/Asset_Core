<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">Scan asset tag</h2></x-slot>
<div class="py-6 max-w-xl px-4 sm:px-6 lg:px-8 space-y-4">
  <div id="reader" class="bg-white shadow rounded"></div>
  <form id="manual" class="flex gap-2">
    <input id="tag" placeholder="…or type a tag e.g. ICT-2026-000001" class="flex-1 border rounded px-3 py-2">
    <button class="px-4 py-2 bg-indigo-600 text-white rounded">Go</button>
  </form>
</div>
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
  const base = @json(url('/a'));
  const go = t => { t = t.trim().split('/').pop(); if (t) location.href = base + '/' + encodeURIComponent(t); };
  document.getElementById('manual').addEventListener('submit', e => { e.preventDefault(); go(document.getElementById('tag').value); });
  new Html5QrcodeScanner('reader', { fps: 10, qrbox: 250 }, false).render(txt => go(txt), () => {});
</script>
</x-app-layout>
