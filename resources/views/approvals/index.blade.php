<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl">Approvals (maker-checker)</h2></x-slot>
<div class="py-6 w-full px-4 sm:px-6 lg:px-8 space-y-3">
  @if(session('status'))<div class="p-3 bg-green-100 rounded">{{ session('status') }}</div>@endif
  @error('approval')<div class="p-3 bg-red-100 rounded">{{ $message }}</div>@enderror
  <div class="bg-white shadow rounded overflow-x-auto"><table class="min-w-full text-sm">
    <thead class="bg-gray-50 text-left"><tr><th class="p-3">Type</th><th class="p-3">Asset</th><th class="p-3">Change</th><th class="p-3">Requested by</th><th class="p-3">Status</th><th class="p-3"></th></tr></thead><tbody>
    @forelse($rows as $r)
      <tr class="border-t align-top">
        <td class="p-3">{{ str($r->type)->replace('_',' ')->title() }}</td>
        <td class="p-3"><a class="text-indigo-600" href="{{ route('assets.show',$r->subject_id) }}">{{ $r->subject?->asset_tag }}</a></td>
        <td class="p-3 text-xs font-mono">{{ json_encode($r->payload) }}<br>{{ $r->reason }}</td>
        <td class="p-3">{{ $r->requester->name }}<br><span class="text-xs">{{ $r->created_at->diffForHumans() }}</span></td>
        <td class="p-3">{{ ucfirst($r->status) }}@if($r->decider) <br><span class="text-xs">by {{ $r->decider->name }}</span>@endif</td>
        <td class="p-3">
          @if($r->status==='pending' && auth()->user()->can('assets.approve') && $r->requested_by !== auth()->id())
            <form method="POST" action="{{ route('approvals.approve',$r) }}" class="inline">@csrf<button class="px-2 py-1 bg-green-600 text-white rounded">Approve</button></form>
            <form method="POST" action="{{ route('approvals.reject',$r) }}" class="inline">@csrf<button class="px-2 py-1 bg-red-600 text-white rounded">Reject</button></form>
          @endif
        </td></tr>
    @empty<tr><td colspan="6" class="p-6 text-center text-gray-500">Nothing to review.</td></tr>@endforelse
  </tbody></table></div>
  {{ $rows->links() }}
</div>
</x-app-layout>
