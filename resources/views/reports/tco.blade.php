<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">Total cost of ownership</h2></x-slot>
<div class="py-6 w-full px-4 sm:px-6 lg:px-8 space-y-4 text-sm">
  <div class="flex gap-2 print:hidden">
    <a class="px-3 py-1 border rounded" href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}">Export CSV</a>
    <button onclick="window.print()" class="px-3 py-1 border rounded">Print / save as PDF</button>
    <a class="px-3 py-1 border rounded" href="{{ route('reports.valuation') }}">Asset valuation</a>
  </div>
  <p class="text-gray-500">Purchase cost plus repair costs and fuel. Showing the {{ $rows->count() }} most expensive of {{ $total }} assets.</p>
  <div class="bg-white shadow rounded overflow-x-auto"><table class="min-w-full">
    <thead class="bg-gray-50 text-left"><tr><th class="p-3">Asset</th><th class="p-3">Category</th><th class="p-3 text-right">Purchase</th><th class="p-3 text-right">Repairs</th><th class="p-3 text-right">Fuel</th><th class="p-3 text-right">Total</th></tr></thead><tbody>
    @foreach($rows as $x)
      <tr class="border-t"><td class="p-3"><a class="text-green-800 underline" href="{{ route('assets.show', $x['asset']) }}">{{ $x['asset']->asset_tag }} · {{ $x['asset']->name }}</a></td><td class="p-3">{{ $x['asset']->category->name }}</td>
        <td class="p-3 text-right">{{ number_format($x['purchase'], 2) }}</td><td class="p-3 text-right">{{ number_format($x['repairs'], 2) }}</td><td class="p-3 text-right">{{ number_format($x['fuel'], 2) }}</td><td class="p-3 text-right font-semibold">{{ number_format($x['total'], 2) }}</td></tr>
    @endforeach
  </tbody></table></div>
</div>
</x-app-layout>
