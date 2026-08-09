Hello {{ $guarantor->first_name }},

{{ $guarantor->artisanProfile?->user?->name ?? 'An artisan' }} listed you as a guarantor on Ise Owo.

Confirm here: {{ $confirmUrl }}

If you did not expect this, decline on that page or ignore this email.
