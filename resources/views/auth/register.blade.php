<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create Account — {{ \App\Models\AdvisorSetting::current()->firm_name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-gradient-to-br from-blue-950 via-indigo-900 to-blue-700 flex items-center justify-center p-4">
    @php $advisor = \App\Models\AdvisorSetting::current(); @endphp
    <div class="w-full max-w-md bg-white rounded-3xl border border-indigo-100 shadow-2xl p-6 sm:p-8">
        <div class="flex items-center gap-3 mb-5">
            @if ($advisor->logo_url)
                <img src="{{ $advisor->logo_url }}" alt="{{ $advisor->firm_name }}" class="h-11 w-11 rounded-xl object-cover border border-indigo-100">
            @else
                <div class="h-11 w-11 rounded-xl bg-gradient-to-br from-blue-950 to-indigo-800 text-amber-200 font-extrabold flex items-center justify-center">
                    {{ strtoupper(substr($advisor->firm_name, 0, 2)) }}
                </div>
            @endif
            <div>
                <h1 class="text-lg font-extrabold text-slate-900">{{ $advisor->firm_name }}</h1>
                <p class="text-xs text-slate-500">Create Your Investor Account</p>
            </div>
        </div>

        {{-- Sign In / Sign Up Switcher --}}
        <div class="grid grid-cols-2 gap-1 p-1 rounded-xl bg-slate-100 border border-slate-200 mb-5 text-xs font-bold">
            <a href="{{ route('login') }}" class="py-2 text-center rounded-lg text-slate-600 hover:text-indigo-900">
                Sign In
            </a>
            <a href="{{ route('register') }}" class="py-2 text-center rounded-lg bg-indigo-900 text-white shadow-sm">
                Sign Up
            </a>
        </div>

        @if ($errors->any())
            <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ \Illuminate\Support\Facades\Route::has('register.submit') ? route('register.submit') : route('register') }}" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Full Name *</label>
                <input type="text" name="name" value="{{ old('name') }}" required autofocus
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-800 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Email Address *</label>
                <input type="email" name="email" value="{{ old('email') }}" required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-800 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Phone / WhatsApp</label>
                <input type="text" name="phone" value="{{ old('phone') }}" placeholder="9198XXXXXXXX"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-800 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Password *</label>
                <input type="password" name="password" required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-800 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Confirm Password *</label>
                <input type="password" name="password_confirmation" required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-800 focus:outline-none">
            </div>

            <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-indigo-900 hover:bg-blue-950 text-white font-bold text-sm transition shadow-sm">
                Create Account
            </button>
        </form>

        <p class="mt-5 text-center text-xs text-slate-500">
            Already have an account?
            <a href="{{ route('login') }}" class="font-bold text-indigo-900 hover:underline">
                Sign In
            </a>
        </p>
    </div>
</body>
</html>