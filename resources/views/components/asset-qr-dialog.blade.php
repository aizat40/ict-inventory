@push('styles')
    <link rel="stylesheet" href="{{ asset('dashboard/asset-qr.css') }}">
@endpush
@push('scripts')
    <script src="{{ asset('dashboard/asset-qr.js') }}" defer></script>
@endpush

<dialog id="asset-qr-dialog" class="contractor-dialog asset-qr-dialog" aria-labelledby="asset-qr-title">
    <div class="dialog-heading">
        <h2 id="asset-qr-title">Asset QR Code</h2>
        <form method="dialog">
            <button class="icon-action" type="submit" aria-label="Close QR dialog" autofocus><flux:icon.x-mark /></button>
        </form>
    </div>
    <p>Scan this QR Code using your smartphone camera to view authorized asset details.</p>
    <div class="asset-qr-preview">
        <p data-qr-status role="status"></p>
        <img data-qr-image alt="QR code for this asset" width="256" height="256" hidden>
    </div>
    <dl class="contractor-details">
        @foreach (['type' => 'Device Type', 'brand' => 'Brand', 'model' => 'Model', 'running' => 'Running Number', 'serial' => 'Serial Number', 'project' => 'Project Title', 'company' => 'Contractor Company'] as $key => $label)
            <div><dt>{{ $label }}</dt><dd data-qr-field="{{ $key }}"></dd></div>
        @endforeach
    </dl>
    <div class="asset-qr-actions" aria-label="QR actions">
        <a class="secondary-action" data-qr-link="png" hidden>Download PNG</a>
        <a class="secondary-action" data-qr-link="svg" hidden>Download SVG</a>
        <button class="secondary-action" type="button" data-qr-link="label" data-open-label aria-haspopup="dialog" aria-controls="asset-label-dialog" hidden><flux:icon.printer aria-hidden="true" /> Print Label</button>
    </div>
</dialog>
<dialog id="asset-label-dialog" class="asset-label-dialog" aria-labelledby="asset-label-dialog-title">
    <div class="asset-label-dialog-heading">
        <div><flux:icon.printer aria-hidden="true" /><h2 id="asset-label-dialog-title">Print Asset Label</h2></div>
        <button type="button" class="icon-action" data-close-label aria-label="Close label settings"><flux:icon.x-mark /></button>
    </div>
    <iframe title="Label settings and preview" data-label-frame></iframe>
</dialog>
