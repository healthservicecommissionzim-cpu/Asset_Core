<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">Asset valuation</h2></x-slot>
<div class="py-6 w-full px-4 sm:px-6 lg:px-8 space-y-4 text-sm">
  <div class="flex flex-wrap gap-2 items-end print:hidden">
    <form class="flex flex-wrap gap-2 items-end">
      <label>As at <input type="date" name="as_of" value="{{ $asOf->toDateString() }}" class="border rounded px-2 py-1"></label>
      <label>Group by <select name="group" class="border rounded px-2 py-1">@foreach(['category','branch','department'] as $g)<option value="{{ $g }}" @selected($group === $g)>{{ ucfirst($g) }}</option>@endforeach</select></label>
      <button class="px-3 py-1 border rounded">Run</button>
    </form>
    <a class="px-3 py-1 border rounded" href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}">Export CSV</a>
    <button onclick="window.print()" class="px-3 py-1 border rounded">Print / save as PDF</button>
    <a class="px-3 py-1 border rounded" href="{{ route('reports.tco') }}">Total cost of ownership</a>
  </div>

  <div class="bg-white shadow rounded overflow-x-auto"><table class="min-w-full">
    <thead class="bg-gray-50 text-left"><tr><th class="p-3">{{ ucfirst($group) }}</th><th class="p-3 text-right">Items</th><th class="p-3 text-right">Cost</th><th class="p-3 text-right">Accumulated depreciation</th><th class="p-3 text-right">Net book value</th><th class="p-3 text-right">Expense {{ $asOf->year }}</th></tr></thead><tbody>
    @forelse($rows as $name => $x)
      <tr class="border-t"><td class="p-3">{{ $name }}</td><td class="p-3 text-right">{{ number_format($x['count']) }}</td><td class="p-3 text-right">{{ number_format($x['cost'], 2) }}</td>
        <td class="p-3 text-right">{{ number_format($x['accumulated'], 2) }}</td><td class="p-3 text-right font-semibold">{{ number_format($x['book'], 2) }}</td><td class="p-3 text-right">{{ number_format($x['expense'], 2) }}</td></tr>
    @empty<tr><td colspan="6" class="p-6 text-center text-gray-500">No depreciable assets in your scope.</td></tr>@endforelse
    </tbody>
    @if($rows)<tfoot class="border-t-2 font-semibold"><tr><td class="p-3">Total</td><td class="p-3 text-right">{{ number_format(collect($rows)->sum('count')) }}</td>
      @foreach(['cost', 'accumulated', 'book', 'expense'] as $k)<td class="p-3 text-right">{{ number_format(collect($rows)->sum($k), 2) }}</td>@endforeach</tr></tfoot>@endif
  </table></div>

  @if($excluded)
  <p class="text-gray-500">Not included: @foreach($excluded as $reason => $n){{ $n }} asset(s) – {{ $reason }}{{ ! $loop->last ? '; ' : '.' }}@endforeach
    Rules come from each category (Administration &rarr; System settings).</p>
  @endif
</div>
</x-app-layout>
