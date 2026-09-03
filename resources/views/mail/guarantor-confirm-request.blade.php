@extends('mail.layout')

@section('content')
<p>Hello {{ $guarantor->first_name }},</p>
<p>
    <strong>{{ $guarantor->artisanProfile?->user?->name ?? 'An artisan' }}</strong>
    listed you as a guarantor on Ise Owo.
</p>
<p>Please confirm that you know them and agree to act as their guarantor:</p>
<p><a href="{{ $confirmUrl }}">Confirm as guarantor</a></p>
<p>If you did not expect this request, you can decline on the same page or ignore this email.</p>
@endsection
