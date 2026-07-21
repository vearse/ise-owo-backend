@php
    $brandLegal = config('brand.legal_name', 'Ise Owo Marketplace Limited');
    $brandProduct = config('brand.product_name', 'Ise Owo');
    $brandTagline = config('brand.tagline', 'Skilled Hands for Your Home');
    $supportEmail = config('brand.support_email', 'support@iseowoapp.com');
    $logoUrl = config('brand.logo_url') ?: rtrim((string) config('app.url'), '/').'/images/logo.png';
    $year = now()->year;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>{{ $subject ?? $brandProduct }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f4f5;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1c1917;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f4f4f5;">
    <tr>
        <td align="center" style="padding:32px 16px;">
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:600px;background-color:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e7e5e4;">
                <tr>
                    <td align="center" style="padding:32px 32px 24px;background-color:#ffffff;border-bottom:1px solid #f5f5f4;">
                        <img src="{{ $logoUrl }}" alt="{{ $brandProduct }}" width="180" style="display:block;max-width:180px;height:auto;border:0;" />
                    </td>
                </tr>
                <tr>
                    <td style="padding:32px;font-size:16px;line-height:1.6;color:#44403c;">
                        @yield('content')
                    </td>
                </tr>
                <tr>
                    <td style="padding:24px 32px;background-color:#134F37;color:#fafaf9;font-size:13px;line-height:1.5;text-align:center;">
                        <p style="margin:0 0 8px;font-weight:600;color:#ffffff;">{{ $brandLegal }}</p>
                        <p style="margin:0 0 12px;color:#e7e5e4;">{{ $brandTagline }}</p>
                        <p style="margin:0;font-size:12px;color:#d6d3d1;">
                            &copy; {{ $year }} {{ $brandLegal }}. All rights reserved.
                            @if ($supportEmail)
                                <br>
                                <a href="mailto:{{ $supportEmail }}" style="color:#ffffff;text-decoration:underline;">{{ $supportEmail }}</a>
                            @endif
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
