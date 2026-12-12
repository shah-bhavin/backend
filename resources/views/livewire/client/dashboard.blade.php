<div class="space-y-6">
    <div class="rounded-2xl bg-gradient-to-br from-blue-950 to-indigo-900 p-5 sm:p-6 text-white shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="text-[11px] font-bold uppercase tracking-wider text-amber-200">FD Wealth Vault</div>
            <h1 class="mt-0.5 text-xl sm:text-2xl font-extrabold">Welcome back, {{ auth()->user()->name }}</h1>
            <p class="text-xs sm:text-sm text-indigo-100 mt-0.5">Live Fixed Deposit portfolio valuation &amp; upcoming maturities.</p>
        </div>
        <a href="{{ route('client.fds') }}"
            class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs sm:text-sm font-extrabold transition shadow-sm text-center shrink-0">
            Manage Fixed Deposits
        </a>
    </div>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Total Invested</div>
            <div class="mt-2 text-2xl font-extrabold text-slate-900 tabular-nums">{{ $cards['total_invested'] }}</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Current Value</div>
            <div class="mt-2 text-2xl font-extrabold text-indigo-900 tabular-nums">{{ $cards['current_value'] }}</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Accrued Gain</div>
            <div class="mt-2 text-2xl font-extrabold text-amber-600 tabular-nums">{{ $cards['accrued_gain'] }}</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Maturity Payout</div>
            <div class="mt-2 text-2xl font-extrabold text-indigo-950 tabular-nums">{{ $cards['maturity_payout'] }}</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Maturing within 30 days --}}
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-base font-extrabold text-slate-900">Maturing Within 30 Days</h2>
                <a href="{{ route('client.fds') }}" class="text-xs font-bold text-indigo-900 hover:underline">View All</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($upcomingFds as $fd)
                    @php $eval = $calculator->evaluateDeposit($fd); @endphp
                    <div class="py-3 flex items-center justify-between gap-4">
                        <div>
                            <div class="font-bold text-sm text-slate-900">{{ $fd->institution_name }} — {{ $fd->scheme_name ?: $fd->category->label() }}</div>
                            <div class="text-xs text-slate-500">Matures {{ $fd->maturity_date->format('d M Y') }} • <span class="font-semibold text-amber-700">{{ $eval['days_to_maturity'] }}d left</span></div>
                        </div>
                        <div class="text-right">
                            <div class="text-sm font-extrabold text-indigo-900 tabular-nums">{{ $calculator->formatInr($eval['maturity_payout'], true) }}</div>
                            <div class="text-[11px] text-slate-400">@ {{ number_format((float) $fd->interest_rate, 2) }}% p.a.</div>
                        </div>
                    </div>
                @empty
                    <p class="py-6 text-sm text-slate-500">No deposits maturing in the next 30 days.</p>
                @endforelse
            </div>
        </div>

        {{-- Dedicated Advisor Contact Card --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between space-y-4">
            <div>
                <div class="inline-block px-2.5 py-0.5 rounded-md bg-amber-100 text-[11px] font-extrabold uppercase tracking-wider text-amber-800">Dedicated Advisor</div>
                <h2 class="mt-2 text-lg font-extrabold text-slate-900">{{ $advisor->advisor_name }}</h2>
                <p class="text-xs text-slate-500">{{ $advisor->firm_name }}</p>
                @if ($advisor->email)
                    <p class="mt-3 text-xs text-slate-600">{{ $advisor->email }}</p>
                @endif
            </div>

            <div class="flex flex-col gap-2 pt-2">
                @if ($advisor->phone)
                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $advisor->phone) }}"
                        class="w-full text-center py-2 px-3 rounded-xl border border-indigo-200 hover:bg-indigo-50 text-xs font-bold text-indigo-950">
                        Call Advisor ({{ $advisor->phone }})
                    </a>
                @endif
                @if ($advisor->whatsapp_link)
                    <a href="{{ $advisor->whatsapp_link }}" target="_blank" rel="noopener"
                        class="w-full text-center py-2 px-3 rounded-xl bg-indigo-900 hover:bg-blue-950 text-xs font-bold text-white">
                        Chat on WhatsApp
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>