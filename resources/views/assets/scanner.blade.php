@extends($layout)

@section('title', 'Scan QR Code')
@section('breadcrumb', 'Inventory')

@push('styles')
    <link rel="stylesheet" href="{{ asset('dashboard/asset-scanner.css') }}">
@endpush

@section('workspace-top')
    @if ($contractor)
        <span class="contractor-top-name">{{ $contractor->company_name }}</span>
    @endif
@endsection

@section('content')
    <div class="scanner-page" data-scanner data-asset-prefix="{{ $prefix }}">
        <div class="scanner-heading">
            <div>
                <h1 id="scanner-title">Scan QR Code</h1>
                <p>Scan an asset code to open its details.</p>
            </div>
        </div>
        <div class="scanner-grid">
            <section class="scanner-panel" aria-labelledby="scanner-camera-title">
                <div class="scanner-panel-heading">
                    <flux:icon.video-camera aria-hidden="true" />
                    <h2 id="scanner-camera-title">Camera</h2>
                </div>
                <div class="scanner-preview">
                    <video playsinline muted aria-label="Live camera preview"></video>
                    <span class="scanner-frame" aria-hidden="true"></span>
                    <p class="scanner-inactive">Camera is off</p>
                </div>
                <div class="scanner-actions">
                    <button type="button" data-start>Start Camera</button>
                    <button type="button" data-stop disabled>Stop Camera</button>
                    <button type="button" data-switch hidden>Switch Camera</button>
                    <button type="button" data-torch aria-pressed="false" hidden>Flashlight</button>
                </div>
                <p class="scanner-status" data-camera-status role="status">Camera is off. Start it when you are ready to scan.</p>
            </section>
            <section class="scanner-panel scanner-alternatives" aria-labelledby="scanner-alternatives-title">
                <div class="scanner-panel-heading">
                    <flux:icon.qr-code aria-hidden="true" />
                    <h2 id="scanner-alternatives-title">Other ways to scan</h2>
                </div>
                <label class="scanner-dropzone" for="scanner-image" data-dropzone tabindex="0" role="button" aria-describedby="scanner-upload-help">
                    <flux:icon.arrow-up-tray aria-hidden="true" />
                    <strong>Choose a QR image</strong>
                    <span>Click to browse or drop a file here</span>
                    <small id="scanner-upload-help">PNG, JPEG or WebP · Up to 10 MB · Stays on this device</small>
                    <span data-filename aria-live="polite"></span>
                </label>
                <input class="scanner-file-input" id="scanner-image" type="file" accept="image/png,image/jpeg,image/webp">
                <form data-manual>
                    <label for="scanner-lookup">Asset URL or UUID</label>
                    <input id="scanner-lookup" type="text" required maxlength="512" autocapitalize="off" spellcheck="false">
                    <button type="submit">Open Asset Details</button>
                </form>
                <p class="scanner-status" data-lookup-status role="status"></p>
                <noscript>Enable JavaScript to use the scanner.</noscript>
            </section>
        </div>
    </div>
    @vite('resources/js/asset-scanner.js')
@endsection
