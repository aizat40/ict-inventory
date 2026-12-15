<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Print Asset Label · StockSync IT</title>
    <link rel="stylesheet" href="{{ asset('dashboard/asset-scan.css') }}">
    <link rel="stylesheet" href="{{ asset('dashboard/asset-label.css') }}">
    <style id="label-page-size" media="print">@page { size: 60mm 40mm; margin: 0; }</style>
    <script src="{{ asset('dashboard/asset-label.js') }}" defer></script>
</head>
<body>
    <main class="scan-shell scan-main label-workspace">
        <div class="label-controls scan-card">
            <a href="{{ route($inventory) }}">Back to Inventory</a>
            <h1>Print Asset Label</h1>
            <p>Choose actual size or 100% scaling in your printer settings.</p>
            <label for="label-size">Label size</label>
            <select id="label-size">
                <option value="small">Small · 50 × 30 mm</option>
                <option value="standard" selected>Standard · 60 × 40 mm</option>
                <option value="large">Large · 80 × 50 mm</option>
            </select>
            <fieldset>
                <legend>Show on label</legend>
                @foreach (['logo' => 'Logo', 'model' => 'Brand and model', 'serial' => 'Serial number', 'running' => 'Running number'] as $key => $label)
                    <label><input type="checkbox" data-label-option="{{ $key }}" checked> {{ $label }}</label>
                @endforeach
            </fieldset>
            <button id="label-print" type="button" disabled>Print Label</button>
            <button id="label-cancel" type="button" data-cancel-label>Cancel</button>
            <p id="label-status" role="status">Loading the QR code…</p>
            <noscript>Enable JavaScript to customize and print the label.</noscript>
        </div>
        <section class="label-preview" aria-label="Label preview">
            <article id="asset-label" data-size="standard" data-printable="false">
                <img class="label-qr" src="{{ route('assets.qr', $device->qr_uuid) }}" alt="Asset QR code">
                <div class="label-content">
                    <img class="label-logo" data-label-field="logo" src="{{ asset('images/logo.png') }}" alt="">
                    <strong>StockSync IT</strong>
                    <b>ICT HARDWARE ASSET TAG</b>
                    <span data-label-field="running"><b>Running:</b> {{ $device->running_number }}</span>
                    <span data-label-field="serial"><b>Serial:</b> {{ $device->serial_number }}</span>
                    <span data-label-field="model">{{ $device->model->brand }} {{ $device->model->model_name }}</span>
                    <small>SCAN TO VIEW ASSET DETAILS</small>
                </div>
            </article>
        </section>
    </main>
</body>
</html>
