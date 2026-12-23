<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">Confirm receipt of equipment</h2></x-slot>
<div class="py-6 max-w-xl px-4 sm:px-6 lg:px-8">
  <div class="bg-white shadow rounded p-6 space-y-3">
    <p><b>{{ $assignment->asset->asset_tag }}</b> — {{ $assignment->asset->name }}<br>
       Serial: {{ $assignment->asset->serial_number ?? '—' }} · Condition: {{ $assignment->condition_out ?? '—' }}</p>
    @if($assignment->ack_at)
      <p class="text-green-700">You confirmed receipt on {{ $assignment->ack_at->toDayDateTimeString() }}.</p>
    @else
      @error('agree')<p class="text-red-600">{{ $message }}</p>@enderror
      <form method="POST" action="{{ route('handover.confirm', $assignment) }}" class="space-y-3">@csrf
        <label class="flex gap-2"><input type="checkbox" name="agree" value="1"> I confirm I have received this item in the condition stated and accept responsibility for it.</label>
        <label>Type your full name as signature <input name="signature" class="w-full border rounded px-3 py-2" required></label>
        <button class="px-4 py-2 bg-indigo-600 text-white rounded">Confirm receipt</button>
      </form>
    @endif
  </div>
</div>
</x-app-layout>
