<x-mail::message>
# Account deletion request

A new account deletion request was submitted via the public form.

**Phone:** {{ $deletionRequest->phone }}

@if ($deletionRequest->email)
**Email:** {{ $deletionRequest->email }}
@else
**Email:** _Not provided_
@endif

**Reason:** {{ $deletionRequest->reason->label() }}

@if ($deletionRequest->comments)
**Comments:**

{{ $deletionRequest->comments }}
@else
**Comments:** _None_
@endif

**Status:** {{ $deletionRequest->status->value }}

**Submitted:** {{ $deletionRequest->created_at?->timezone(config('app.timezone'))->format('j M Y, g:i A T') ?? '—' }}

**Request IP:** {{ $deletionRequest->ip_address }}

**Request ID:** #{{ $deletionRequest->id }}

Please verify the phone number against an existing user account and process deletion within 30 days.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
