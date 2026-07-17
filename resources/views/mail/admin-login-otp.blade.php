@extends('mail.layout')

@section('content')
    <p style="margin:0 0 16px;">Hello,</p>
    <p style="margin:0 0 16px;">Use the sign-in code below to finish signing in to the {{ config('brand.product_name', 'Ise Owo') }} admin panel.</p>
    <p style="margin:0 0 24px;text-align:center;">
        <span style="display:inline-block;padding:16px 28px;background-color:#f5f5f4;border-radius:8px;font-size:28px;font-weight:700;letter-spacing:6px;color:#1A6B4A;">{{ $code }}</span>
    </p>
    <p style="margin:0 0 16px;">This code expires in <strong>{{ $minutes }} {{ $minuteLabel }}</strong>. Do not share it with anyone.</p>
    <p style="margin:0;color:#78716c;font-size:14px;">If you did not attempt to sign in, secure your account and contact your platform administrator.</p>
@endsection
