@extends('mail.layout')

@section('content')
    <h1 style="margin:0 0 16px;font-size:22px;color:#1c1917;">Deletion request cancelled</h1>
    <p style="margin:0 0 20px;">
        Your pending account deletion request has been cancelled. Your Ise Owo account remains active.
    </p>
    <p style="margin:0;font-size:14px;color:#78716c;">
        If you need help, contact
        <a href="mailto:{{ config('marketing.account_deletion_support_email', 'support@iseowoapp.com') }}">
            {{ config('marketing.account_deletion_support_email', 'support@iseowoapp.com') }}
        </a>.
    </p>
@endsection
