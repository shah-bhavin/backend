<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'FD Portfolio Management' }} — {{ \App\Models\AdvisorSetting::current()->firm_name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Manifest File -->
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#2563eb">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="LaravelApp">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
    <!-- Manifest File -->
    @livewireStyles
</head>

<body class="bg-slate-50 text-slate-900 antialiased selection:bg-emerald-100 selection:text-emerald-900">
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
                        class="h-9 w-9 rounded-lg object-cover border border-slate-200">
                    @else
                    <div
                        class="h-9 w-9 rounded-lg bg-emerald-600 text-white font-bold flex items-center justify-center text-sm">
                        {{ strtoupper(substr($advisor->firm_name, 0, 2)) }}
                    </div>
                    @endif
                    <div class="truncate">
                        <div class="font-semibold text-slate-900 text-sm sm:text-base truncate">{{ $advisor->firm_name
                            }}</div>
                        <div class="text-xs text-slate-500 truncate">{{ $advisor->advisor_name }}</div>
                    </div>
                </div>

                <nav class="hidden md:flex items-center gap-6 text-sm font-medium">
                    @if ($authUser->isAdmin())
                    <a href="{{ route('admin.dashboard') }}"
                        class="{{ request()->routeIs('admin.dashboard') ? 'text-emerald-700' : 'text-slate-600 hover:text-slate-900' }}">Overview</a>
                    <a href="{{ route('admin.clients') }}"
                        class="{{ request()->routeIs('admin.clients*') ? 'text-emerald-700' : 'text-slate-600 hover:text-slate-900' }}">Clients</a>
                    <a href="{{ route('admin.settings') }}"
                        class="{{ request()->routeIs('admin.settings') ? 'text-emerald-700' : 'text-slate-600 hover:text-slate-900' }}">Advisor
                        Settings</a>
                    @else
                    <a href="{{ route('client.dashboard') }}"
                        class="{{ request()->routeIs('client.dashboard') ? 'text-emerald-700' : 'text-slate-600 hover:text-slate-900' }}">Dashboard</a>
                    <a href="{{ route('client.fds') }}"
                        class="{{ request()->routeIs('client.fds') ? 'text-emerald-700' : 'text-slate-600 hover:text-slate-900' }}">My
                        FDs</a>
                    @endif
                </nav>

                <div class="flex items-center gap-3">
                    <div class="text-right hidden sm:block">
                        <div class="text-xs font-semibold text-slate-800">{{ $authUser->name }}</div>
                        <div class="text-[11px] uppercase tracking-wider text-slate-400">{{ $authUser->role->value }}
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                            class="px-3 py-1.5 text-xs font-medium rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-100 transition">
                            Logout
                        </button>
                    </form>
                    <button id="installBtn" style="display:none;">
                        Install App
                    </button>
                </div>
            </div>

            <div
                class="md:hidden border-t border-slate-100 px-4 py-2 flex items-center gap-4 text-xs font-medium bg-slate-50/70">
                @if ($authUser->isAdmin())
                <a href="{{ route('admin.dashboard') }}"
                    class="{{ request()->routeIs('admin.dashboard') ? 'text-emerald-700 font-semibold' : 'text-slate-600' }}">Overview</a>
                <a href="{{ route('admin.clients') }}"
                    class="{{ request()->routeIs('admin.clients*') ? 'text-emerald-700 font-semibold' : 'text-slate-600' }}">Clients</a>
                <a href="{{ route('admin.settings') }}"
                    class="{{ request()->routeIs('admin.settings') ? 'text-emerald-700 font-semibold' : 'text-slate-600' }}">Settings</a>
                @else
                <a href="{{ route('client.dashboard') }}"
                    class="{{ request()->routeIs('client.dashboard') ? 'text-emerald-700 font-semibold' : 'text-slate-600' }}">Dashboard</a>
                <a href="{{ route('client.fds') }}"
                    class="{{ request()->routeIs('client.fds') ? 'text-emerald-700 font-semibold' : 'text-slate-600' }}">My
                    FDs</a>
                @endif
            </div>
        </header>

        <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
            @if (session('status'))
            <div
                class="mb-6 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800 font-medium">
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

        installBtn.style.display = 'block';

    });

    installBtn.addEventListener('click', async () => {

        if (!deferredPrompt) {
            return;
        }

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

            navigator.serviceWorker.register(
                '/service-worker.js'
            )
            .then(function (registration) {

                console.log(
                    'PWA Service Worker Registered:',
                    registration.scope
                );

            })
            .catch(function (error) {

                console.error(
                    'Service Worker Registration Failed:',
                    error
                );

            });

        });

    }
    </script>
</body>

</html>