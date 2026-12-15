<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">System settings · Categories and depreciation</h2></x-slot>
<div class="py-6 w-full px-4 sm:px-6 lg:px-8 space-y-4 text-sm">
  @if(session('status'))<div class="p-3 bg-green-100 rounded">{{ session('status') }}</div>@endif
  @if($errors->any())<div class="p-3 bg-red-100 rounded">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

  <p class="text-gray-600">Book values are calculated monthly from each asset’s purchase date. Items costing less than the capitalisation threshold are expensed and not depreciated. Declining balance uses the double-declining rate.</p>

  <form method="POST" action="{{ route('admin.settings.general') }}" class="bg-white shadow rounded p-4 grid md:grid-cols-4 gap-4 items-end">@csrf @method('PUT')
    <h3 class="font-semibold md:col-span-4">General settings</h3>
    <label>Capitalisation threshold (per unit) <input type="number" step="0.01" min="0" name="capitalisation_threshold" value="{{ \App\Support\Settings::get('capitalisation_threshold', config('hsc.capitalisation_threshold')) }}" class="border rounded px-2 py-1 w-full"></label>
    <label>Alert lead time (days) <input type="number" min="1" max="365" name="alert_lead_days" value="{{ \App\Support\Settings::get('alert_lead_days', 30) }}" class="border rounded px-2 py-1 w-full"></label>
    <label>Send SMS only for <select name="sms_min_severity" class="border rounded px-2 py-1 w-full">@foreach(['critical' => 'urgent alerts', 'warning' => 'warnings and urgent', 'info' => 'all alerts'] as $k => $l)<option value="{{ $k }}" @selected(\App\Support\Settings::get('sms_min_severity', config('sms.min_severity')) === $k)>{{ $l }}</option>@endforeach</select></label>
    <div></div>
    <fieldset class="md:col-span-4"><legend class="font-medium">Require a second approver (maker-checker) for</legend><div class="flex flex-wrap gap-4 mt-1">
      @foreach(['approval_cost_edit' => 'Cost changes', 'approval_disposal' => 'Retiring / disposing assets', 'approval_transfer' => 'Transfers between branches'] as $k => $l)
        <label class="flex items-center gap-1"><input type="checkbox" name="{{ $k }}" value="1" @checked(\App\Support\Settings::get($k, true))> {{ $l }}</label>@endforeach</div></fieldset>
    <div class="md:col-span-4"><button class="px-4 py-2 bg-green-800 text-white rounded">Save general settings</button></div>
  </form>

  <div class="bg-white shadow rounded overflow-x-auto"><table class="min-w-full">
    <thead class="bg-gray-50 text-left"><tr><th class="p-3">Category</th><th class="p-3">Prefix</th><th class="p-3">Method</th><th class="p-3">Useful life (years)</th><th class="p-3">Salvage %</th><th class="p-3"></th></tr></thead><tbody>
    @foreach($categories as $c)
      <form method="POST" action="{{ route('admin.settings.categories.update', $c) }}">@csrf @method('PUT')
      <tr class="border-t"><td class="p-3">{{ $c->name }} <span class="text-gray-400">({{ $c->kind }})</span></td><td class="p-3 font-mono">{{ $c->code }}</td>
        <td class="p-3"><select name="depreciation_method" class="border rounded px-2 py-1"><option value="straight_line" @selected($c->depreciation_method === 'straight_line')>Straight-line</option><option value="declining_balance" @selected($c->depreciation_method === 'declining_balance')>Declining balance</option></select></td>
        <td class="p-3"><input type="number" min="1" max="50" name="useful_life_years" value="{{ $c->useful_life_years }}" class="border rounded px-2 py-1 w-24"></td>
        <td class="p-3"><input type="number" min="0" max="90" name="salvage_percent" value="{{ $c->salvage_percent }}" class="border rounded px-2 py-1 w-24"></td>
        <td class="p-3"><button class="px-3 py-1 border rounded">Save</button></td></tr></form>
    @endforeach
  </tbody></table></div>

  <form method="POST" action="{{ route('admin.settings.categories.store') }}" class="bg-white shadow rounded p-4 flex flex-wrap gap-2 items-end">@csrf
    <h3 class="font-semibold w-full">Add a category</h3>
    <input name="name" placeholder="Name" class="border rounded px-2 py-1" required><input name="code" placeholder="Prefix (2-5 letters)" maxlength="5" class="border rounded px-2 py-1 w-40" required>
    <select name="kind" class="border rounded px-2 py-1"><option value="movable">Movable</option><option value="ict">ICT</option><option value="vehicle">Vehicle</option></select>
    <select name="depreciation_method" class="border rounded px-2 py-1"><option value="straight_line">Straight-line</option><option value="declining_balance">Declining balance</option></select>
    <input type="number" name="useful_life_years" value="5" min="1" class="border rounded px-2 py-1 w-24"><input type="number" name="salvage_percent" value="10" min="0" max="90" class="border rounded px-2 py-1 w-24">
    <button class="px-3 py-1 bg-green-800 text-white rounded">Add</button>
  </form>
</div>
</x-app-layout>
