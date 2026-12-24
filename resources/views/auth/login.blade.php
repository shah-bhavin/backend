<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign In — {{ \App\Models\AdvisorSetting::current()->firm_name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="min-h-screen flex items-center justify-center px-4 py-8">
    @php $advisor = \App\Models\AdvisorSetting::current(); @endphp
    <div class="w-full max-w-md rounded-3xl bg-white/95 backdrop-blur border border-sky-200 shadow-xl p-6 sm:p-7">
        <div class="flex items-center gap-3 mb-5">
            @if ($advisor->logo_url)
            <img src="{{ $advisor->logo_url }}" alt="{{ $advisor->firm_name }}"
                class="h-11 w-11 rounded-xl object-cover border border-indigo-100">
            @else
            <div
                class="h-11 w-11 rounded-xl bg-gradient-to-br from-blue-950 to-indigo-800 text-amber-200 font-extrabold flex items-center justify-center">
                {{ strtoupper(substr($advisor->firm_name, 0, 2)) }}
            </div>
            @endif
            <div>
                <h1 class="text-lg font-extrabold text-slate-900">{{ $advisor->firm_name }}</h1>
                <p class="text-xs text-slate-500">Fixed Deposit Portfolio Portal</p>
            </div>
        </div>

        {{-- Sign In / Sign Up Switcher --}}
        <div class="grid grid-cols-2 gap-1 p-1 rounded-xl bg-slate-100 border border-slate-200 mb-5 text-xs font-bold">
            <a href="{{ route('login') }}" class="py-2 text-center rounded-lg bg-indigo-900 text-white shadow-sm">
                Sign In
            </a>
            @if (\Illuminate\Support\Facades\Route::has('register'))
            <a href="{{ route('register') }}" class="py-2 text-center rounded-lg text-slate-600 hover:text-indigo-900">
                Sign Up
            </a>
            @endif
        </div>

        @if ($errors->any())
        <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700">
            {{ $errors->first() }}
        </div>
        @endif

        <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Email
                    Address</label>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-800 focus:outline-none">
            </div>

            <div>
                <label
                    class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Password</label>
                <input type="password" name="password" required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-800 focus:outline-none">
            </div>

            <div class="flex items-center justify-between text-xs text-slate-600">
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="remember"
                        class="rounded border-slate-300 text-indigo-900 focus:ring-indigo-800">
                    <span>Keep me signed in</span>
                </label>
            </div>

            <button type="submit"
                class="w-full py-2.5 px-4 rounded-xl bg-sky-700 hover:bg-sky-800 text-white font-extrabold rounded-2xl font-bold text-sm transition shadow-sm">
                Sign In to Portfolio
            </button>
        </form>
        <p class="mt-5 text-center text-xs text-slate-500">
            Forgot your password?
            <a href="{{ route('password.request') }}" class="font-bold text-indigo-900 hover:underline">
                Click Here
            </a>
        </p>
        @if (\Illuminate\Support\Facades\Route::has('register'))
        <p class="mt-5 text-center text-xs text-slate-500">
            New client?
            <a href="{{ route('register') }}" class="font-bold text-indigo-900 hover:underline">
                Create an account
            </a>
        </p>
        @endif
    </div>
</body>

</html>