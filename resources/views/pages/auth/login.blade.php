<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign In · StockSync IT</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('landing/login.css') }}">
</head>
<body class="login-page">
    <aside class="identity" aria-label="StockSync IT">
        <img class="official-logo" src="{{ asset('images/logo.png') }}" alt="StockSync IT">
        <div class="identity-copy">
            <h2>Manage smarter.<br>Track better.</h2>
            <p>Your centralized workspace for contractors, projects and ICT hardware inventory.</p>
        </div>
        <svg class="equipment" viewBox="0 58 560 284" role="img" aria-label="A labeled inventory diagram connecting a desktop PC, laptop and printer to their project">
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
    </aside>
    <main class="access">
        <a class="back-link" href="{{ route('home') }}"><flux:icon.arrow-left aria-hidden="true" /> Back to Home</a>
        <section class="credentials" aria-labelledby="welcome">
            <flux:icon.lock-closed class="security-icon" aria-hidden="true" />
            <h1 id="welcome">Welcome back.</h1>
            <p class="intro">Sign in to access your ICT workspace.</p>
            <x-auth-session-status role="status" :status="session('status')" />
            <x-passkey-verify />
            <form method="POST" action="{{ route('login.store') }}" id="login-form">
                @csrf
                <label for="email">Email address</label>
                <div class="field">
                    <flux:icon.envelope aria-hidden="true" />
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required placeholder="you@company.com" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                </div>
                @error('email') <p class="error" id="email-error" role="alert">{{ $message }}</p> @enderror
                <label for="password">Password</label>
                <div class="field">
                    <flux:icon.key aria-hidden="true" />
                    <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="Enter your password" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                    <button hidden type="button" id="visibility" aria-label="Show password" aria-controls="password"><flux:icon.eye /><flux:icon.eye-slash /></button>
                </div>
                @error('password') <p class="error" id="password-error" role="alert">{{ $message }}</p> @enderror
                <div class="options">
                    <label><input type="checkbox" name="remember" @checked(old('remember'))> Remember me</label>
                    @if(Route::has('password.request')) <a href="{{ route('password.request') }}">Forgot password?</a> @endif
                </div>
                <button class="sign-in" type="submit" data-test="login-button"><span>Sign In</span><flux:icon.arrow-right /></button>
            </form>
            <p class="notice"><flux:icon.shield-check /> Authorized Personnel Only</p>
        </section>
    </main>
    @fluxScripts
    <script src="{{ asset('landing/login.js') }}" defer></script>
</body>
</html>
