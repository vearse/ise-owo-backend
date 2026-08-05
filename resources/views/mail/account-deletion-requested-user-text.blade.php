Your Ise Owo account deletion request was received.

Scheduled deletion date: {{ $deletionRequest->scheduled_deletion_at?->timezone(config('app.timezone'))->format('j M Y') ?? 'within 30 days' }}

You can cancel this request from Settings → Delete Account in the app.

If you did not request this, contact {{ config('marketing.account_deletion_support_email', 'support@iseowoapp.com') }} immediately.
