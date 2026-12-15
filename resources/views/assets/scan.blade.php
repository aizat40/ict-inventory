<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>{{ $details ? 'Asset Details' : 'Asset Unavailable' }} · StockSync IT</title>
    <link rel="icon" href="{{ asset('images/logo.png') }}" type="image/png">
    <link rel="stylesheet" href="{{ asset('dashboard/asset-scan.css') }}">
</head>
<body>
    <a class="scan-skip" href="#asset-content">Skip to asset information</a>
    <header class="scan-header">
        <div class="scan-shell scan-header-inner">
            <div class="scan-brand">
                <img src="{{ asset('images/logo.png') }}" width="52" height="44" alt="StockSync IT">
                <span>Asset Details</span>
            </div>
            <nav class="scan-nav" aria-label="Workspace">
                <a href="{{ route($inventory) }}"><flux:icon.arrow-left aria-hidden="true" /> Back to Inventory</a>
                <a href="{{ route($dashboard) }}">Dashboard</a>
                <a href="{{ route('assets.scanner') }}">Scan Another Asset</a>
                @if (!empty($labelUrl))
                    <a href="{{ $labelUrl }}">Print Label</a>
                @endif
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit">Sign out</button>
                </form>
            </nav>
        </div>
    </header>
    <main id="asset-content" class="scan-shell scan-main">
        @if ($details)
            <section class="scan-identity" aria-labelledby="asset-title">
                <div class="scan-device-icon"><x-dynamic-component :component="'flux::icon.'.$details['icon']" aria-hidden="true" /></div>
                <div class="scan-summary">
                    <p class="scan-kicker">{{ $details['type'] }} · Registered Asset</p>
                    <h1 id="asset-title">{{ $details['title'] }}</h1>
                    <p class="scan-authorized"><flux:icon.shield-check aria-hidden="true" /> Authorized Asset Access</p>
                </div>
            </section>
            <div class="scan-grid">
                @foreach ($details['sections'] as $heading => $fields)
                    <section class="scan-card" aria-labelledby="asset-section-{{ $loop->index }}">
                        <h2 id="asset-section-{{ $loop->index }}">{{ $heading }}</h2>
                        <dl>
                            @foreach ($fields as $label => $value)
                                <div>
                                    <dt>{{ $label }}</dt>
                                    <dd @class(['scan-identifier' => in_array($label, ['Serial Number', 'Running Number'])])>{{ filled($value) ? $value : 'Not Recorded' }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>
                @endforeach
            </div>
        @else
            <section class="scan-card scan-unavailable">
                <h1>Asset unavailable</h1>
                <p>Asset unavailable or you do not have permission to view this record.</p>
                <a href="{{ route($inventory) }}">Back to Inventory</a>
            </section>
        @endif
    </main>
</body>
</html>
