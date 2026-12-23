@php
  $st = $vehicle->serviceStatus();
  $pct = min(100, max(0, $vehicle->kmSinceService() / max(1, $vehicle->service_interval_km) * 100));
  $bar = ['ok' => 'bg-green-600', 'due_soon' => 'bg-amber-500', 'overdue' => 'bg-red-600'][$st];
  $canFleet = auth()->user()->can('fleet', $asset);
  $canTrip = auth()->user()->can('logTrip', $asset);
  $inp = 'border rounded px-2 py-1 w-full';
@endphp

<div class="bg-white shadow rounded p-4 space-y-3">
  <h3 class="font-semibold">Vehicle details</h3>
  <div class="grid md:grid-cols-3 gap-3 text-sm">
    <div><b>Registration</b><br>{{ $vehicle->registration_plate ?? '—' }}</div>
    <div><b>Fuel</b><br>{{ $vehicle->fuel_type ?? '—' }}</div>
    <div><b>Odometer</b><br>{{ number_format($vehicle->odometer_km) }} km</div>
    <div><b>Assigned driver</b><br>{{ $vehicle->driver?->name ?? '—' }}</div>
    <div><b>Insurance</b><br>{{ $vehicle->insurance_provider ?? '—' }} {{ $vehicle->insurance_policy_no }} · {{ $vehicle->insurance_expiry?->toFormattedDateString() ?? '—' }}</div>
    <div><b>Road licence expiry</b><br>{{ $vehicle->road_licence_expiry?->toFormattedDateString() ?? '—' }}</div>
  </div>

  <div>
    <div class="text-xs text-gray-500">Service every {{ number_format($vehicle->service_interval_km) }} km</div>
    <div class="h-3 bg-gray-200 rounded overflow-hidden my-1"><div class="h-3 {{ $bar }}" style="width:{{ $pct }}%"></div></div>
    <div class="text-sm">{{ number_format($vehicle->kmSinceService()) }} km since last service ·
      {{ $vehicle->kmToService() <= 0 ? 'overdue by '.number_format(-$vehicle->kmToService()).' km' : 'next due in '.number_format($vehicle->kmToService()).' km' }}
      @if($canFleet && $vehicle->exists)
        <form method="POST" action="{{ route('vehicle.serviced', $asset) }}" class="inline">@csrf<button class="ml-2 px-2 py-0.5 border rounded text-xs">Record service done</button></form>
      @endif
    </div>
  </div>

  @if($canFleet)
  <form method="POST" action="{{ route('vehicle.update', $asset) }}" class="grid md:grid-cols-4 gap-2 text-sm border-t pt-3">@csrf @method('PUT')
    <label>Plate <input name="registration_plate" value="{{ old('registration_plate', $vehicle->registration_plate) }}" class="{{ $inp }}"></label>
    <label>Fuel <select name="fuel_type" class="{{ $inp }}"><option value="">—</option>@foreach(['petrol','diesel','hybrid','electric'] as $f)<option @selected(old('fuel_type',$vehicle->fuel_type)==$f)>{{ $f }}</option>@endforeach</select></label>
    <label>Odometer (km) <input type="number" min="0" name="odometer_km" value="{{ old('odometer_km', $vehicle->odometer_km ?? 0) }}" class="{{ $inp }}"></label>
    <label>Service interval (km) <input type="number" min="1000" name="service_interval_km" value="{{ old('service_interval_km', $vehicle->service_interval_km ?? 10000) }}" class="{{ $inp }}"></label>
    <label>Insurer <input name="insurance_provider" value="{{ old('insurance_provider', $vehicle->insurance_provider) }}" class="{{ $inp }}"></label>
    <label>Policy no. <input name="insurance_policy_no" value="{{ old('insurance_policy_no', $vehicle->insurance_policy_no) }}" class="{{ $inp }}"></label>
    <label>Insurance expiry <input type="date" name="insurance_expiry" value="{{ old('insurance_expiry', $vehicle->insurance_expiry?->toDateString()) }}" class="{{ $inp }}"></label>
    <label>Road licence expiry <input type="date" name="road_licence_expiry" value="{{ old('road_licence_expiry', $vehicle->road_licence_expiry?->toDateString()) }}" class="{{ $inp }}"></label>
    <label>Assigned driver <select name="assigned_driver_id" class="{{ $inp }}"><option value="">—</option>@foreach($drivers as $d)<option value="{{ $d->id }}" @selected(old('assigned_driver_id',$vehicle->assigned_driver_id)==$d->id)>{{ $d->name }}</option>@endforeach</select></label>
    <div class="md:col-span-3 flex items-end"><button class="px-3 py-1 bg-green-800 text-white rounded">Save vehicle details</button></div>
  </form>
  @endif
</div>

@if($canTrip)
<div class="grid lg:grid-cols-3 gap-4">
  <form method="POST" action="{{ route('trips.store', $asset) }}" class="bg-white shadow rounded p-4 space-y-2 text-sm">@csrf
    <h3 class="font-semibold">Log a trip</h3>
    @error('start_odometer')<div class="text-red-600">{{ $message }}</div>@enderror
    <div class="grid grid-cols-2 gap-2">
      <label>Start km <input type="number" min="0" name="start_odometer" value="{{ old('start_odometer', $vehicle->odometer_km) }}" class="{{ $inp }}" required></label>
      <label>End km <input type="number" min="0" name="end_odometer" value="{{ old('end_odometer') }}" class="{{ $inp }}" required></label>
      <label>Started <input type="datetime-local" name="started_at" value="{{ old('started_at') }}" class="{{ $inp }}" required></label>
      <label>Ended <input type="datetime-local" name="ended_at" value="{{ old('ended_at') }}" class="{{ $inp }}" required></label>
      <label>From <input name="origin" value="{{ old('origin') }}" class="{{ $inp }}"></label>
      <label>To <input name="destination" value="{{ old('destination') }}" class="{{ $inp }}"></label>
    </div>
    <input name="purpose" value="{{ old('purpose') }}" placeholder="Purpose" class="{{ $inp }}">
    <button class="px-3 py-1 bg-green-800 text-white rounded">Save trip</button>
  </form>

  <form method="POST" action="{{ route('fuel.store', $asset) }}" class="bg-white shadow rounded p-4 space-y-2 text-sm">@csrf
    <h3 class="font-semibold">Log fuel</h3>
    <div class="grid grid-cols-2 gap-2">
      <label>Date <input type="date" name="filled_at" value="{{ old('filled_at', today()->toDateString()) }}" class="{{ $inp }}" required></label>
      <label>Litres <input type="number" step="0.01" name="litres" value="{{ old('litres') }}" class="{{ $inp }}" required></label>
      <label>Cost <input type="number" step="0.01" name="total_cost" value="{{ old('total_cost') }}" class="{{ $inp }}"></label>
      <label>Odometer <input type="number" name="odometer_km" value="{{ old('odometer_km', $vehicle->odometer_km) }}" class="{{ $inp }}" required></label>
    </div>
    <input name="station" placeholder="Station" class="{{ $inp }}">
    <button class="px-3 py-1 bg-green-800 text-white rounded">Save fuel</button>
  </form>

  <form method="POST" action="{{ route('incidents.store', $asset) }}" class="bg-white shadow rounded p-4 space-y-2 text-sm">@csrf
    <h3 class="font-semibold">Report an incident</h3>
    <div class="grid grid-cols-2 gap-2">
      <label>When <input type="datetime-local" name="occurred_at" class="{{ $inp }}" required></label>
      <label>Type <select name="type" class="{{ $inp }}">@foreach(['accident','breakdown','theft','damage','other'] as $t)<option>{{ $t }}</option>@endforeach</select></label>
      <label>Police report no. <input name="police_report_no" class="{{ $inp }}"></label>
      <label>Estimated cost <input type="number" step="0.01" name="estimated_cost" class="{{ $inp }}"></label>
    </div>
    <textarea name="description" placeholder="What happened?" class="{{ $inp }}" required></textarea>
    <button class="px-3 py-1 bg-green-800 text-white rounded">Submit report</button>
  </form>
</div>
@endif

<div class="grid lg:grid-cols-3 gap-4 text-sm">
  <div class="bg-white shadow rounded p-4 overflow-x-auto"><h3 class="font-semibold mb-2">Recent trips</h3>
    <table class="w-full"><tbody>@forelse($trips as $t)<tr class="border-t"><td>{{ $t->started_at->format('d M') }}</td><td>{{ $t->driver->name }}</td><td>{{ number_format($t->distance) }} km</td><td>{{ $t->purpose }}</td></tr>
      @empty<tr><td class="text-gray-500">No trips logged.</td></tr>@endforelse</tbody></table></div>
  <div class="bg-white shadow rounded p-4 overflow-x-auto"><h3 class="font-semibold mb-2">Fuel</h3>
    <table class="w-full"><tbody>@forelse($fuelLogs as $f)<tr class="border-t"><td>{{ $f->filled_at->format('d M') }}</td><td>{{ $f->litres }} L</td><td>{{ number_format($f->total_cost, 2) }}</td><td>{{ number_format($f->odometer_km) }} km</td></tr>
      @empty<tr><td class="text-gray-500">No fuel logged.</td></tr>@endforelse</tbody></table></div>
  <div class="bg-white shadow rounded p-4 overflow-x-auto"><h3 class="font-semibold mb-2">Incidents</h3>
    <table class="w-full"><tbody>@forelse($incidents as $i)<tr class="border-t align-top"><td>{{ $i->occurred_at->format('d M') }}</td><td>{{ $i->type }}</td><td>{{ \Illuminate\Support\Str::limit($i->description, 60) }}</td>
      <td>@if($i->status === 'open')@if($canFleet)<form method="POST" action="{{ route('incidents.close', $i) }}">@csrf<button class="underline text-green-800">Close</button></form>@else open @endif @else closed @endif</td></tr>
      @empty<tr><td class="text-gray-500">No incidents.</td></tr>@endforelse</tbody></table></div>
</div>
