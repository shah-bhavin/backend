<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'FD Wealth Vault' }} — {{ \App\Models\AdvisorSetting::current()->firm_name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#1e3a8a">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ \App\Models\AdvisorSetting::current()->firm_name }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
    @livewireStyles
</head>
<body class="bg-slate-50 text-slate-900 antialiased selection:bg-indigo-100 selection:text-indigo-900">
    @php
        $advisor = \App\Models\AdvisorSetting::current();
        $authUser = auth()->user();
    @endphp

    @if ($authUser)
        <div class="min-h-screen flex flex-col">
            <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
                <div class="max-w-5xl mx-auto px-4 h-14 flex items-center justify-between gap-3">
                    <a href="{{ route('portfolio') }}" class="flex items-center gap-2.5 min-w-0">
                        @if ($advisor->logo_url)
                            <img src="{{ $advisor->logo_url }}" alt="{{ $advisor->firm_name }}"
                                class="h-8 w-8 rounded-xl object-cover border border-indigo-100">
                        @else
                            <div class="h-8 w-8 rounded-xl bg-gradient-to-br from-blue-950 to-indigo-800 text-amber-200 font-extrabold flex items-center justify-center text-xs">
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
                                class="px-2.5 py-1.5 text-xs font-bold rounded-xl {{ request()->routeIs('admin.settings') ? 'bg-indigo-900 text-white' : 'text-indigo-950 hover:bg-indigo-50' }}">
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
                                class="px-3 py-1.5 text-xs font-bold rounded-xl border border-indigo-200 text-indigo-950 hover:bg-indigo-50">
                                Logout
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <main class="flex-1 max-w-5xl w-full mx-auto px-4 py-4 sm:py-6">
                @if (session('status'))
                    <div class="mb-4 rounded-xl bg-indigo-50 border border-indigo-200 px-4 py-2.5 text-xs sm:text-sm text-indigo-950 font-semibold">
                        {{ session('status') }}
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    @else
        {{ $slot }}
    @endif

    @livewireScripts
    <script>
        let deferredPrompt;
        const installBtn = document.getElementById('installBtn');
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;
            installBtn.style.display = 'inline-block';
        });
        installBtn.addEventListener('click', async () => {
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