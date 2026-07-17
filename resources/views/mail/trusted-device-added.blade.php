@extends('mail.layout')

@section('content')
    <p style="margin:0 0 16px;">Hello,</p>
    <p style="margin:0 0 16px;">A device was added to your trusted list on {{ config('brand.product_name', 'Ise Owo') }}.</p>
    <p style="margin:0 0 8px;"><strong>Device:</strong> {{ $deviceLabel }}</p>
    <p style="margin:0 0 8px;"><strong>Platform:</strong> {{ $platform }}</p>
    <p style="margin:0 0 24px;"><strong>When:</strong> {{ $trustedAt }}</p>
    <p style="margin:0 0 16px;">Trusted devices can sign in without an extra verification code. You can review or remove trusted devices anytime under <strong>Settings → Security → Trusted devices</strong>.</p>
    <p style="margin:0;color:#78716c;font-size:14px;">If you did not add this device, remove it and change your password immediately.</p>
@endsection
