<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Scan QR Code · StockSync IT</title>
    <link rel="icon" href="{{ asset('images/logo.png') }}" type="image/png">
    <link rel="stylesheet" href="{{ asset('dashboard/asset-scan.css') }}">
    <link rel="stylesheet" href="{{ asset('dashboard/asset-scanner.css') }}">
    @vite('resources/js/asset-scanner.js')
</head>
<body>
    <a href="#scanner-title" class="scan-skip">Skip to scanner</a>
    <header class="scan-header">
        <div class="scan-shell scan-header-inner">
            <div class="scan-brand"><img src="{{ asset('images/logo.png') }}" width="52" height="44" alt="StockSync IT"></div>
            <nav class="scan-nav" aria-label="Workspace">
                <a href="{{ route($inventory) }}">Back to Inventory</a>
                <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">Sign out</button></form>
            </nav>
        </div>
    </header>
    <main class="scan-shell scan-main scanner" data-scanner data-asset-prefix="{{ $prefix }}">
        <h1 id="scanner-title">Scan QR Code</h1>
        <p>Align the asset QR Code within the frame.</p>
        <div class="scanner-grid">
            <section class="scan-card" aria-labelledby="scanner-camera-title">
                <h2 id="scanner-camera-title">Camera</h2>
                <div class="scanner-preview">
                    <video playsinline muted aria-label="Live camera preview"></video>
                    <span class="scanner-frame" aria-hidden="true"></span>
                </div>
                <div class="scanner-actions">
                    <button type="button" data-start>Start Camera</button>
                    <button type="button" data-stop disabled>Stop Camera</button>
                    <button type="button" data-switch hidden>Switch Camera</button>
                    <button type="button" data-torch aria-pressed="false" hidden>Flashlight</button>
                </div>
                <p data-camera-status role="status">Camera is off.</p>
            </section>
            <section class="scan-card scanner-alternatives" aria-labelledby="scanner-alternatives-title">
                <h2 id="scanner-alternatives-title">Other ways to scan</h2>
                <label for="scanner-image">Upload QR Image</label>
                <input id="scanner-image" type="file" accept="image/png,image/jpeg,image/webp">
                <p class="scanner-hint">PNG, JPEG or WebP, up to 10 MB. The image stays on this device.</p>
                <form data-manual>
                    <label for="scanner-lookup">Asset URL or UUID</label>
                    <input id="scanner-lookup" type="text" required maxlength="512" autocapitalize="off" spellcheck="false">
                    <button type="submit">Open Asset Details</button>
                </form>
                <p data-lookup-status role="status"></p>
                <noscript>Enable JavaScript to use the scanner.</noscript>
            </section>
        </div>
    </main>
</body>
</html>
