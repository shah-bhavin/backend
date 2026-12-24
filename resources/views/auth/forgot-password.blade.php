<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Forgot Password</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[#e8f3fc] flex items-center justify-center p-4 text-slate-900">
    <div class="w-full max-w-md rounded-3xl bg-white/95 border border-sky-200 shadow-xl p-6 sm:p-7 space-y-5">
        <div>
            <h1 class="text-xl font-extrabold text-sky-950">Forgot Password</h1>
            <p class="text-xs text-slate-500 mt-1">Enter your registered email to receive a reset link.</p>
        </div>

        @if (session('status'))
            <div class="rounded-2xl bg-sky-50 border border-sky-200 px-3.5 py-2.5 text-xs font-semibold text-sky-900">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Email Address</label>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus
                    class="w-full rounded-2xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none">
                @error('email') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <button type="submit"
                class="w-full h-11 rounded-2xl bg-sky-700 hover:bg-sky-800 text-white text-sm font-extrabold transition">
                Send Reset Link
            </button>
        </form>

        <div class="text-center">
            <a href="{{ route('login') }}" class="text-xs font-bold text-sky-700 hover:underline">Back to Login</a>
        </div>
    </div>
</body>
</html>
