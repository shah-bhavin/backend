<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verify Your Email</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[#e8f3fc] flex items-center justify-center p-4 text-slate-900">
    <div class="w-full max-w-md rounded-3xl bg-white/95 border border-sky-200 shadow-xl p-6 sm:p-7 space-y-5">
        <div>
            <h1 class="text-xl font-extrabold text-sky-950">Verify Email Address</h1>
            <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">
                Access is restricted until you verify your email. Please click the verification link we sent to your inbox.
            </p>
        </div>

        @if (session('status') === 'verification-link-sent' || session('status'))
            <div class="rounded-2xl bg-sky-50 border border-sky-200 px-3.5 py-2.5 text-xs font-semibold text-sky-900">
                A fresh verification link has been sent to your email address.
            </div>
        @endif

        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit"
                class="w-full h-11 rounded-2xl bg-sky-700 hover:bg-sky-800 text-white text-sm font-extrabold transition">
                Resend Verification Email
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="text-center">
            @csrf
            <button type="submit" class="text-xs font-bold text-slate-500 hover:text-slate-800">
                Logout
            </button>
        </form>
    </div>
</body>
</html>