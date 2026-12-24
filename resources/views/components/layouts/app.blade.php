<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'FD Wealth Vault' }} — {{ \App\Models\AdvisorSetting::current()->firm_name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    @php
        $advisor = \App\Models\AdvisorSetting::current();
        $authUser = auth()->user();
    @endphp
    <meta name="theme-color" content="#0284c7">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ $advisor->firm_name }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
    <style>
        :root {
            --bg-app: #e8f3fc;
            --surface: #f7fbff;
            --accent: #0284c7;
            --accent-ink: #0c4a6e;
            --card-border: #bfdbfe;
            --pattern-opacity: 0.14;
        }
        body.app-themed {
            background-color: var(--bg-app);
            position: relative;
        }
        body.app-themed::before {
            content: "";
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 0;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='120' height='120' viewBox='0 0 120 120' fill='none' stroke='%230284c7' stroke-opacity='0.45' stroke-width='1.2'%3E%3Ccircle cx='24' cy='24' r='7'/%3E%3Cpath d='M78 18l12 12M90 18L78 30'/%3E%3Crect x='18' y='76' width='14' height='14' rx='3' transform='rotate(15 25 83)'/%3E%3Cpath d='M74 86c6-9 16-9 22 0'/%3E%3Ccircle cx='62' cy='56' r='2.5' fill='%230284c7' fill-opacity='0.45'/%3E%3C/svg%3E");
            background-repeat: repeat;
            background-size: 160px 160px;
            opacity: var(--pattern-opacity);
        }
        .app-shell {
            position: relative;
            z-index: 1;
        }
        .fd-hero-card,
        .fd-deposit-card {
            background-color: var(--surface);
            border: 1px solid var(--card-border);
            color: #0f172a;
        }
    </style>
    @livewireStyles
</head>
<body class="app-themed text-slate-900 antialiased selection:bg-sky-200 selection:text-sky-950">
    @if ($authUser)
        <div class="app-shell min-h-screen flex flex-col">
            <header class="bg-white/95 backdrop-blur border-b border-sky-200 sticky top-0 z-30">
                <div class="max-w-5xl mx-auto px-4 h-14 flex items-center justify-between gap-3">
                    <a href="{{ route('portfolio') }}" class="flex items-center gap-2.5 min-w-0">
                        @if ($advisor->logo_url)
                            <img src="{{ $advisor->logo_url }}" alt="{{ $advisor->firm_name }}"
                                class="h-8 w-8 rounded-xl object-cover border border-sky-200">
                        @else
                            <div class="h-8 w-8 rounded-xl text-white font-extrabold flex items-center justify-center text-xs"
                                style="background-color: var(--accent);">
                                {{ strtoupper(substr($advisor->firm_name, 0, 2)) }}
                            </div>
                        @endif
                        <span class="font-extrabold text-slate-900 text-sm sm:text-base truncate">{{ $advisor->firm_name }}</span>
                        @if (method_exists($authUser, 'isAdmin') && $authUser->isAdmin())
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase bg-amber-100 text-amber-800">
                                ADMIN
                            </span>
                        @endif
                    </a>

                    <div class="flex items-center gap-2">
                        @if (method_exists($authUser, 'isAdmin') && $authUser->isAdmin())
                            <a href="{{ route('admin.settings') }}"
                                class="px-2.5 py-1.5 text-xs font-bold rounded-xl {{ request()->routeIs('admin.settings') ? 'bg-sky-700 text-white' : 'text-sky-950 hover:bg-sky-50' }}">
                                Settings
                            </a>
                        @endif
                        <button id="installBtn" type="button" style="display:none;"
                            class="px-2.5 py-1.5 text-xs font-bold rounded-xl bg-amber-100 text-amber-900">
                            Install
                        </button>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                class="px-3 py-1.5 text-xs font-bold rounded-xl border border-sky-200 bg-white text-sky-950 hover:bg-sky-50">
                                Logout
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <main class="flex-1 max-w-5xl w-full mx-auto px-4 py-4 sm:py-6">
                @if (session('status'))
                    <div class="mb-4 rounded-xl bg-sky-100 border border-sky-300 px-4 py-2.5 text-xs sm:text-sm text-sky-950 font-semibold">
                        {{ session('status') }}
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    @else
        <div class="app-shell">
            {{ $slot }}
        </div>
    @endif

    @livewireScripts
    <script>
        let deferredPrompt;
        const installBtn = document.getElementById('installBtn');
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;
            if (installBtn) installBtn.style.display = 'inline-block';
        });
        installBtn?.addEventListener('click', async () => {
            if (!deferredPrompt) return;
            deferredPrompt.prompt();
            await deferredPrompt.userChoice;
            deferredPrompt = null;
            installBtn.style.display = 'none';
        });
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => navigator.serviceWorker.register('/service-worker.js'));
        }
    </script>
</body>
</html>