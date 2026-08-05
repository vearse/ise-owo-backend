@extends('mail.layout')

@section('content')
    <h1 style="margin:0 0 16px;font-size:22px;color:#1c1917;">Account deletion requested</h1>
    <p style="margin:0 0 20px;">
        We received your request to delete your Ise Owo account. Your account is scheduled for deletion on
        <strong>{{ $deletionRequest->scheduled_deletion_at?->timezone(config('app.timezone'))->format('j M Y') ?? 'within 30 days' }}</strong>.
    </p>
    <p style="margin:0 0 20px;">
        Until then, you can still sign in and use the app. Open <strong>Settings → Delete Account</strong> to see the countdown or cancel the request.
    </p>
    <p style="margin:0;font-size:14px;color:#78716c;">
        If you did not make this request, contact
        <a href="mailto:{{ config('marketing.account_deletion_support_email', 'support@iseowoapp.com') }}">
            {{ config('marketing.account_deletion_support_email', 'support@iseowoapp.com') }}
        </a>
        immediately.
    </p>
@endsection
