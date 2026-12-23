<p>Hello {{ $assignment->assignee->name }},</p>
<p>The following item has been assigned to you:</p>
<p><b>{{ $assignment->asset->asset_tag }}</b> — {{ $assignment->asset->name }}</p>
<p>Please <a href="{{ $url }}">confirm receipt here</a> (link valid for 7 days; you must be logged in).</p>
