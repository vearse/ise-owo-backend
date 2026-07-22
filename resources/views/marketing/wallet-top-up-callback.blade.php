<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Returning to Ise Owo</title>
    <meta name="description" content="Complete your wallet top-up in the Ise Owo app.">
    <meta name="theme-color" content="#1A6B4A">
    <link rel="icon" href="/images/favicon/favicon.ico" sizes="any">
    <style>
        body { font-family: system-ui, sans-serif; margin: 0; min-height: 100vh; display: grid; place-items: center; background: #fafaf9; color: #1c1917; padding: 24px; }
        .card { max-width: 420px; width: 100%; background: #fff; border: 1px solid #e7e5e4; border-radius: 16px; padding: 28px; box-shadow: 0 8px 30px rgba(0,0,0,.06); text-align: center; }
        h1 { font-size: 1.35rem; margin: 0 0 8px; }
        p { color: #57534e; line-height: 1.5; margin: 0 0 20px; }
        .btn { display: inline-block; width: 100%; box-sizing: border-box; padding: 14px 18px; border-radius: 12px; font-weight: 700; text-decoration: none; margin-bottom: 10px; }
        .btn-primary { background: #1A6B4A; color: #fff; }
        .btn-secondary { background: #fff; color: #1A6B4A; border: 2px solid #1A6B4A; }
        .muted { font-size: 12px; color: #78716c; margin-top: 16px; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Payment received</h1>
        <p>Returning you to the Ise Owo app to confirm your wallet balance.</p>
        <a id="open-app" class="btn btn-primary" href="#">Open app</a>
        @if(!empty($playStoreUrl) && $playStoreUrl !== '#')
            <a class="btn btn-secondary" href="{{ $playStoreUrl }}">Get on Google Play</a>
        @endif
        @if(!empty($appStoreUrl) && $appStoreUrl !== '#')
            <a class="btn btn-secondary" href="{{ $appStoreUrl }}">Download on App Store</a>
        @endif
        <p class="muted">If nothing happens, open Ise Owo and check your wallet.</p>
    </div>
    <script>
        (function () {
            var reference = @json($reference);
            var schemes = @json(array_values($customSchemes));
            var httpsUrl = window.location.href;
            var openLink = document.getElementById('open-app');
            if (openLink) {
                openLink.href = httpsUrl;
            }
            if (!reference) {
                return;
            }
            if (window.ReactNativeWebView) {
                window.ReactNativeWebView.postMessage(JSON.stringify({
                    type: 'wallet_top_up_callback',
                    reference: reference
                }));
                return;
            }
            if (!schemes.length) {
                return;
            }
            var custom = schemes[0] + '://wallet/top-up/callback?reference=' + encodeURIComponent(reference);
            window.location.href = custom;
        })();
    </script>
</body>
</html>
