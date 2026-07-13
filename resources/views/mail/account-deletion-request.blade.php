@extends('mail.layout')

@section('content')
    <h1 style="margin:0 0 16px;font-size:22px;color:#1c1917;">Account deletion request</h1>
    <p style="margin:0 0 20px;">A new account deletion request was submitted via the public form.</p>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="font-size:15px;">
        <tr>
            <td style="padding:8px 0;border-bottom:1px solid #f5f5f4;color:#78716c;width:140px;">Phone</td>
            <td style="padding:8px 0;border-bottom:1px solid #f5f5f4;font-weight:600;">{{ $deletionRequest->phone }}</td>
        </tr>
        <tr>
            <td style="padding:8px 0;border-bottom:1px solid #f5f5f4;color:#78716c;">Email</td>
            <td style="padding:8px 0;border-bottom:1px solid #f5f5f4;font-weight:600;">
                {{ $deletionRequest->email ?: 'Not provided' }}
            </td>
        </tr>
        <tr>
            <td style="padding:8px 0;border-bottom:1px solid #f5f5f4;color:#78716c;">Reason</td>
            <td style="padding:8px 0;border-bottom:1px solid #f5f5f4;font-weight:600;">{{ $deletionRequest->reason->label() }}</td>
        </tr>
        <tr>
            <td style="padding:8px 0;border-bottom:1px solid #f5f5f4;color:#78716c;vertical-align:top;">Comments</td>
            <td style="padding:8px 0;border-bottom:1px solid #f5f5f4;">{{ $deletionRequest->comments ?: 'None' }}</td>
        </tr>
        <tr>
            <td style="padding:8px 0;border-bottom:1px solid #f5f5f4;color:#78716c;">Status</td>
            <td style="padding:8px 0;border-bottom:1px solid #f5f5f4;">{{ $deletionRequest->status->value }}</td>
        </tr>
        <tr>
            <td style="padding:8px 0;border-bottom:1px solid #f5f5f4;color:#78716c;">Submitted</td>
            <td style="padding:8px 0;border-bottom:1px solid #f5f5f4;">
                {{ $deletionRequest->created_at?->timezone(config('app.timezone'))->format('j M Y, g:i A T') ?? '—' }}
            </td>
        </tr>
        <tr>
            <td style="padding:8px 0;border-bottom:1px solid #f5f5f4;color:#78716c;">Request IP</td>
            <td style="padding:8px 0;border-bottom:1px solid #f5f5f4;">{{ $deletionRequest->ip_address }}</td>
        </tr>
        <tr>
            <td style="padding:8px 0;color:#78716c;">Request ID</td>
            <td style="padding:8px 0;font-weight:600;">#{{ $deletionRequest->id }}</td>
        </tr>
    </table>
    <p style="margin:24px 0 0;font-size:14px;color:#78716c;">
        Please verify the phone number against an existing user account and process deletion within 30 days.
    </p>
@endsection
