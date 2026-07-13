Account deletion request — {{ config('brand.legal_name', 'Ise Owo Marketplace Limited') }}

A new account deletion request was submitted via the public form.

Phone: {{ $deletionRequest->phone }}
Email: {{ $deletionRequest->email ?: 'Not provided' }}
Reason: {{ $deletionRequest->reason->label() }}
Comments: {{ $deletionRequest->comments ?: 'None' }}
Status: {{ $deletionRequest->status->value }}
Submitted: {{ $deletionRequest->created_at?->timezone(config('app.timezone'))->format('j M Y, g:i A T') ?? '—' }}
Request IP: {{ $deletionRequest->ip_address }}
Request ID: #{{ $deletionRequest->id }}

Please verify the phone number against an existing user account and process deletion within 30 days.

— {{ config('brand.legal_name', 'Ise Owo Marketplace Limited') }}
