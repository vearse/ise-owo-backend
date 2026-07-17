@extends('mail.layout')

@section('content')
    <p style="margin:0 0 16px;">Hello,</p>
    <p style="margin:0 0 16px;">We detected a new sign-in to your {{ config('brand.product_name', 'Ise Owo') }} account.</p>
    <p style="margin:0 0 8px;"><strong>Device:</strong> {{ $deviceLabel }}</p>
    <p style="margin:0 0 8px;"><strong>Platform:</strong> {{ $platform }}</p>
    <p style="margin:0 0 24px;"><strong>When:</strong> {{ $signedInAt }}</p>
    <p style="margin:0 0 16px;">If this was you, no action is needed. If you do not recognize this activity, open the app, go to <strong>Settings → Security → Trusted devices</strong>, remove the device, and change your password immediately.</p>
    <p style="margin:0;color:#78716c;font-size:14px;">Need help? Contact support through the app.</p>
@endsection
