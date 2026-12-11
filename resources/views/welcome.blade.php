@php
    $sections = ['home' => 'Home', 'about' => 'About System', 'features' => 'Features', 'workflow' => 'How It Works'];
    $login = Route::has('login') ? route('login') : null;
    $features = [
        ['devices', 'Hardware Inventory', 'Maintain records for PCs, laptops and printers, including serial numbers, running numbers, brands and models.'],
        ['building', 'Contractor Management', 'Manage contractor companies and their associated projects from one place.'],
        ['folder', 'Project Management', 'Organize project titles, contract numbers and the agencies receiving equipment.'],
        ['key', 'Project-Based Access', 'Give regular users read-only access to the projects assigned to them.'],
        ['search', 'Search and Filtering', 'Find hardware records by relevant identifiers and device details.'],
        ['shield', 'Secure Access Control', 'Apply role-based permissions and keep each contractor’s records isolated.'],
    ];
    $steps = [
        ['building', 'Manage Contractors', 'Super Admins manage contractor companies and user accounts.'],
        ['folder', 'Register Projects', 'Contractors organize their projects, contract numbers and supplied agencies.'],
        ['devices', 'Register Hardware', 'Contractors register PCs, laptops and printers under their own projects.'],
        ['search', 'Monitor Inventory', 'Authorized users view hardware records within their permitted projects.'],
    ];
    $roles = [
        ['shield', 'Super Admin', 'Manage users, contractors, projects, hardware records and project access assignments.'],
        ['building', 'Contractor Admin', 'View, create and delete project and hardware records within their own contractor company.'],
        ['key', 'User', 'View assigned projects and their hardware records with read-only access.'],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="StockSync ICT is a centralized platform for contractor, project and ICT hardware inventory management.">
    <title>StockSync ICT | ICT Hardware Inventory</title>
    <link rel="icon" type="image/png" sizes="1024x1024" href="{{ asset('images/logo.png') }}">
    <link rel="stylesheet" href="{{ asset('landing/ict-track.css') }}">
    <script src="{{ asset('landing/ict-track.js') }}" defer></script>
</head>
<body>
<svg class="icon-library" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <symbol id="devices" viewBox="0 0 24 24"><rect x="2" y="3" width="16" height="12" rx="2"/><path d="M6 20h9m-5-5v5"/><rect x="17" y="10" width="5" height="11" rx="1"/></symbol>
    <symbol id="building" viewBox="0 0 24 24"><path d="M3 22h18M5 22V6l7-4 7 4v16M9 9h.01M15 9h.01M9 13h.01M15 13h.01M10 22v-5h4v5"/></symbol>
    <symbol id="folder" viewBox="0 0 24 24"><path d="M3 7V5a2 2 0 0 1 2-2h4l3 3h7a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/><path d="M3 9h18"/></symbol>
    <symbol id="key" viewBox="0 0 24 24"><circle cx="8" cy="15" r="5"/><path d="m12 11 8-8 2 2-2 2 1 1-2 2-1-1-4 4"/></symbol>
    <symbol id="search" viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></symbol>
    <symbol id="shield" viewBox="0 0 24 24"><path d="M12 22c6-3 9-7 9-13V5l-9-3-9 3v4c0 6 3 10 9 13Z"/><path d="m9 12 2 2 4-4"/></symbol>
    <symbol id="arrow" viewBox="0 0 24 24"><path d="M4 12h15m-6-6 6 6-6 6"/></symbol>
    <symbol id="up" viewBox="0 0 24 24"><path d="M12 20V5m-6 6 6-6 6 6"/></symbol>
</svg>
<a class="skip" href="#main">Skip to content</a>
<header class="site-header">
    <div class="wrap nav-row">
        <a href="#home" class="brand"><img src="{{ asset('images/logo.png') }}" alt="StockSync IT" width="1024" height="1024"></a>
        <button class="menu-toggle" type="button" aria-controls="primary-nav" aria-expanded="false" aria-label="Open menu"><span></span><span></span><span></span></button>
        <nav id="primary-nav" aria-label="Main navigation" class="site-nav">
            @foreach ($sections as $id => $label)
                <a href="#{{ $id }}" @if ($id === 'home') aria-current="location" @endif>{{ $label }}</a>
            @endforeach
            @if ($login)
                <a class="button button-small" href="{{ $login }}">Sign In</a>
            @else
                <span class="button button-small unavailable" aria-disabled="true">Sign In unavailable</span>
            @endif
        </nav>
    </div>
</header>
<main id="main">
    <section class="hero" id="home" aria-labelledby="hero-title">
        <div class="wrap hero-grid">
            <div class="hero-copy">
                <p class="eyebrow"><i></i> Centralized ICT asset management</p>
                <h1 id="hero-title"><span>Manage Every Device.</span><span>Track Every Project.</span></h1>
                <p>A centralized platform designed to streamline ICT hardware inventory, contractor management and project-based device tracking through secure and organized access.</p>
                <div class="actions">
                    @if ($login)
                        <a class="button" href="{{ $login }}">Sign In <svg aria-hidden="true"><use href="#arrow"/></svg></a>
                    @else
                        <span class="button unavailable" aria-disabled="true">Sign In unavailable</span>
                    @endif
                    <a class="button button-outline" href="#features">Explore Features</a>
                </div>
            </div>
            <figure class="hero-art">
                <div class="art-frame">
                    <svg class="equipment" viewBox="0 0 560 392" role="img" aria-label="A labeled inventory diagram connecting a desktop PC, laptop and printer to their project">
                        <defs>
                            <pattern id="technical-grid" width="24" height="24" patternUnits="userSpaceOnUse"><path d="M24 0H0v24" fill="none" stroke="#274267" stroke-width="1"/></pattern>
                            <linearGradient id="screen" x2="0%" y2="100%"><stop stop-color="#244c87"/><stop offset="1" stop-color="#101f3b"/></linearGradient>
                            <radialGradient id="halo"><stop stop-color="#2563eb" stop-opacity=".43"/><stop offset="1" stop-color="#2563eb" stop-opacity="0"/></radialGradient>
                        </defs>
                        <rect width="560" height="392" fill="url(#technical-grid)" opacity=".55"/>
                        <ellipse cx="281" cy="205" rx="254" ry="176" fill="url(#halo)"/>
                        <g fill="none" stroke="#38bdf8" opacity=".65">
                            <path d="M93 168v53h187v36m0-69v69m186-89v53H280" stroke-dasharray="5 5"/>
                            <circle cx="93" cy="217" r="4"/><circle cx="466" cy="217" r="4"/><circle cx="280" cy="221" r="4"/>
                        </g>
                        <g class="device-art" stroke="#75c8f5" stroke-width="2" stroke-linejoin="round">
                            <g transform="translate(36 91)">
                                <rect x="0" y="0" width="114" height="72" rx="6" fill="#11213e"/>
                                <rect x="8" y="8" width="98" height="54" rx="3" fill="url(#screen)"/>
                                <path d="M39 88h36m-18-16v16" fill="none"/>
                                <path d="M24 45h38m-38-12h55" opacity=".6"/>
                            </g>
                            <g transform="translate(208 82)">
                                <rect x="10" y="0" width="124" height="85" rx="6" fill="#122342"/>
                                <rect x="18" y="9" width="108" height="66" rx="3" fill="url(#screen)"/>
                                <path d="M10 85h124l10 14H0l10-14Z" fill="#1a355d"/>
                                <path d="M39 29h65M39 43h49m-49 14h36" opacity=".65"/>
                            </g>
                            <g transform="translate(409 90)">
                                <path d="M25 35V6h65v29" fill="#203f6c"/>
                                <rect y="29" width="114" height="56" rx="7" fill="#192e50"/>
                                <path d="M25 67h65v29H25z" fill="#223f65"/>
                                <path d="M37 78h42m-42 8h33" opacity=".65"/>
                                <circle cx="95" cy="44" r="3" fill="#38bdf8"/>
                            </g>
                        </g>
                        <g class="art-labels" fill="#c8dcf8" text-anchor="middle" font-size="14" font-weight="700">
                            <text x="93" y="200">Desktop PC</text><text x="280" y="200">Laptop</text><text x="466" y="200">Printer</text>
                        </g>
                        <g transform="translate(162 258)">
                            <rect width="236" height="67" rx="10" fill="#102343" stroke="#397fc4"/>
                            <rect x="14" y="14" width="39" height="39" rx="8" fill="#1d3d6b"/>
                            <path d="M24 28v-5h9l4 5h7v15H24z" stroke="#7dd3fc" fill="none" stroke-width="2" stroke-linejoin="round"/>
                            <text x="67" y="29" fill="#f1f7ff" font-size="16" font-weight="700">Project inventory</text>
                            <text x="67" y="48" fill="#a7c1e3" font-size="13">Devices by project</text>
                        </g>
                    </svg>
                    <span class="art-corner corner-top"></span><span class="art-corner corner-bottom"></span>
                </div>
                <figcaption><span></span> Illustrative inventory model</figcaption>
            </figure>
        </div>
    </section>

    <section id="about" class="section about wrap" aria-labelledby="about-title">
        <div class="reveal"><p class="label">About the system</p><h2 id="about-title">One Platform.<br>Complete Visibility.</h2>
            <p>ICT Track is designed to centralize the records for ICT hardware supplied to agencies and organizations, with a clear link from each contractor to its projects and equipment.</p></div>
        <ul class="about-list reveal">
            <li><svg aria-hidden="true"><use href="#devices"/></svg> Centralized inventory records</li>
            <li><svg aria-hidden="true"><use href="#building"/></svg> Organized contractor management</li>
            <li><svg aria-hidden="true"><use href="#folder"/></svg> Project-based device tracking</li>
            <li><svg aria-hidden="true"><use href="#shield"/></svg> Controlled access to information</li>
        </ul>
    </section>

    <section id="features" class="section feature-section" aria-labelledby="features-title">
        <div class="wrap">
            <div class="section-heading reveal"><p class="label">Planned capabilities</p><h2 id="features-title">Built for Smarter ICT Management</h2></div>
            <div class="feature-grid">
                @foreach ($features as [$icon, $title, $description])
                    <article class="feature reveal">
                        <span class="tile-icon"><svg aria-hidden="true"><use href="#{{ $icon }}"/></svg></span>
                        <h3>{{ $title }}</h3><p>{{ $description }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section id="workflow" class="section workflow wrap" aria-labelledby="workflow-title">
        <div class="section-heading reveal"><p class="label">How it works</p><h2 id="workflow-title">From Project to Device, Simplified.</h2></div>
        <ol class="steps">
            @foreach ($steps as [$icon, $title, $description])
                <li class="step reveal">
                    <span class="step-icon"><svg aria-hidden="true"><use href="#{{ $icon }}"/></svg><span>{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span></span>
                    <h3>{{ $title }}</h3><p>{{ $description }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    <section class="section role-section" aria-labelledby="roles-title">
        <div class="wrap">
            <div class="section-heading reveal"><h2 id="roles-title">The Right Access for Every Role</h2></div>
            <div class="role-grid">
                @foreach ($roles as [$icon, $title, $description])
                    <article class="role-card reveal"><span class="tile-icon"><svg aria-hidden="true"><use href="#{{ $icon }}"/></svg></span><h3>{{ $title }}</h3><p>{{ $description }}</p></article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="closing" aria-labelledby="closing-title">
        <div class="wrap closing-row reveal">
            <div><h2 id="closing-title">Your ICT Inventory. Connected.</h2><p>Access a centralized workspace designed for organized hardware tracking and controlled project management.</p></div>
            @if ($login)
                <a class="button" href="{{ $login }}">Access System <svg aria-hidden="true"><use href="#arrow"/></svg></a>
            @else
                <span class="button unavailable" aria-disabled="true">Access System unavailable</span>
            @endif
        </div>
    </section>
</main>
<footer>
    <div class="wrap">
        <div class="footer-row">
            <div><a href="#home" class="brand"><img src="{{ asset('images/logo.png') }}" alt="StockSync IT" width="1024" height="1024"></a><p>Centralized ICT hardware, contractor and project records.</p></div>
            <nav aria-label="Footer navigation">
                @foreach ($sections as $id => $label)
                    <a href="#{{ $id }}">{{ $label }}</a>
                @endforeach
            </nav>
        </div>
        <div class="footer-meta"><small>&copy; {{ now()->year }} StockSync ICT</small><small><svg aria-hidden="true"><use href="#shield"/></svg> Authorized Access Only</small></div>
    </div>
</footer>
<a class="back-top" href="#home" aria-label="Back to top" hidden><svg aria-hidden="true"><use href="#up"/></svg></a>
</body>
</html>
