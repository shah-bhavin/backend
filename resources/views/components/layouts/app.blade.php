<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'FD Wealth Vault' }} — {{ \App\Models\AdvisorSetting::current()->firm_name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Manifest File -->
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#1e3a8a">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ \App\Models\AdvisorSetting::current()->firm_name }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
    <!-- Manifest File -->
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
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    @if ($advisor->logo_url)
                    <img src="{{ $advisor->logo_url }}" alt="{{ $advisor->firm_name }}"
                        class="h-9 w-9 rounded-xl object-cover border border-indigo-100">
                    @else
                    <div
                        class="h-9 w-9 rounded-xl bg-gradient-to-br from-blue-950 to-indigo-800 text-amber-200 font-extrabold flex items-center justify-center text-sm shadow-sm">
                        {{ strtoupper(substr($advisor->firm_name, 0, 2)) }}
                    </div>
                    @endif
                    <div class="truncate">
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-slate-900 text-sm sm:text-base truncate">{{ $advisor->firm_name }}</span>
                            @if ($authUser->isAdmin())
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase tracking-wider bg-amber-100 text-amber-800">
                                Admin
                            </span>
                            @endif
                        </div>
                        <div class="text-xs text-slate-500 truncate">{{ $advisor->advisor_name }}</div>
                    </div>
                </div>

                <nav class="hidden md:flex items-center gap-6 text-sm font-semibold">
                    @if ($authUser->isAdmin())
                    <a href="{{ route('admin.dashboard') }}"
                        class="{{ request()->routeIs('admin.dashboard') ? 'text-indigo-800 border-b-2 border-amber-500 pb-0.5' : 'text-slate-600 hover:text-indigo-900' }}">Overview</a>
                    <a href="{{ route('admin.clients') }}"
                        class="{{ request()->routeIs('admin.clients*') ? 'text-indigo-800 border-b-2 border-amber-500 pb-0.5' : 'text-slate-600 hover:text-indigo-900' }}">Clients & FDs</a>
                    <a href="{{ route('admin.settings') }}"
                        class="{{ request()->routeIs('admin.settings') ? 'text-indigo-800 border-b-2 border-amber-500 pb-0.5' : 'text-slate-600 hover:text-indigo-900' }}">Advisor Settings</a>
                    @else
                    <a href="{{ route('client.dashboard') }}"
                        class="{{ request()->routeIs('client.dashboard') ? 'text-indigo-800 border-b-2 border-amber-500 pb-0.5' : 'text-slate-600 hover:text-indigo-900' }}">Overview</a>
                    <a href="{{ route('client.fds') }}"
                        class="{{ request()->routeIs('client.fds') ? 'text-indigo-800 border-b-2 border-amber-500 pb-0.5' : 'text-slate-600 hover:text-indigo-900' }}">My Deposits</a>
                    @endif
                </nav>

                <div class="flex items-center gap-2.5">
                    <div class="text-right hidden sm:block">
                        <div class="text-xs font-bold text-slate-800">{{ $authUser->name }}</div>
                        <div class="text-[11px] uppercase tracking-wider text-slate-400">{{ $authUser->role->value }}</div>
                    </div>
                    <button id="installBtn" type="button" style="display:none;"
                        class="px-3 py-1.5 text-xs font-bold rounded-xl bg-amber-100 text-amber-900 hover:bg-amber-200 transition">
                        Install App
                    </button>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                            class="px-3 py-1.5 text-xs font-semibold rounded-xl border border-indigo-200 text-indigo-900 hover:bg-indigo-50 transition">
                            Logout
                        </button>
                    </form>
                </div>
            </div>

            <div
                class="md:hidden border-t border-slate-100 px-4 py-2 flex items-center gap-5 text-xs font-semibold bg-slate-50/80">
                @if ($authUser->isAdmin())
                <a href="{{ route('admin.dashboard') }}"
                    class="{{ request()->routeIs('admin.dashboard') ? 'text-indigo-800 font-bold' : 'text-slate-600' }}">Overview</a>
                <a href="{{ route('admin.clients') }}"
                    class="{{ request()->routeIs('admin.clients*') ? 'text-indigo-800 font-bold' : 'text-slate-600' }}">Clients & FDs</a>
                <a href="{{ route('admin.settings') }}"
                    class="{{ request()->routeIs('admin.settings') ? 'text-indigo-800 font-bold' : 'text-slate-600' }}">Settings</a>
                @else
                <a href="{{ route('client.dashboard') }}"
                    class="{{ request()->routeIs('client.dashboard') ? 'text-indigo-800 font-bold' : 'text-slate-600' }}">Overview</a>
                <a href="{{ route('client.fds') }}"
                    class="{{ request()->routeIs('client.fds') ? 'text-indigo-800 font-bold' : 'text-slate-600' }}">My Deposits</a>
                @endif
            </div>
        </header>

        <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
            @if (session('status'))
            <div
                class="mb-6 rounded-xl bg-indigo-50 border border-indigo-200 px-4 py-3 text-sm text-indigo-900 font-medium">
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
            const { outcome } = await deferredPrompt.userChoice;
            console.log('Install outcome:', outcome);
            deferredPrompt = null;
            installBtn.style.display = 'none';
        });
    </script>
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('/service-worker.js')
                    .then(function (registration) {
                        console.log('PWA Service Worker Registered:', registration.scope);
                    })
                    .catch(function (error) {
                        console.error('Service Worker Registration Failed:', error);
                    });
            });
        }
    </script>
</body>

</html>