<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset Password</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[#e8f3fc] flex items-center justify-center p-4 text-slate-900">
    <div class="w-full max-w-md rounded-3xl bg-white/95 border border-sky-200 shadow-xl p-6 sm:p-7 space-y-5">
        <div>
            <h1 class="text-xl font-extrabold text-sky-950">Reset Password</h1>
            <p class="text-xs text-slate-500 mt-1">Choose a new password for your account.</p>
            @if (!empty($logoSrc))
                <td style="width:48px;vertical-align:middle;padding-right:12px;">
                    <img src="{{ $logoSrc }}" alt="{{ $advisor->firm_name ?? 'Logo' }}"
                        style="width:44px;height:44px;border-radius:10px;object-fit:cover;background:#ffffff;display:block;">
                </td>
            @endif
        </div>

        <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Email Address</label>
                <input type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus
                    class="w-full rounded-2xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none">
                @error('email') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">New Password</label>
                <input type="password" name="password" required
                    class="w-full rounded-2xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none">
                @error('password') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Confirm Password</label>
                <input type="password" name="password_confirmation" required
                    class="w-full rounded-2xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none">
            </div>

            <button type="submit"
                class="w-full h-11 rounded-2xl bg-sky-700 hover:bg-sky-800 text-white text-sm font-extrabold transition">
                Save New Password
            </button>
        </form>
    </div>
</body>
</html>
