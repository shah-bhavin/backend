<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Welcome back, {{ auth()->user()->name }}</h1>
            <p class="text-sm text-slate-500">Live Fixed Deposit portfolio valuation & upcoming maturities.</p>
        </div>
        <a href="{{ route('client.fds') }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition">
            Manage Fixed Deposits
        </a>
    </div>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Invested</div>
            <div class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ $cards['total_invested'] }}</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Current Value</div>
            <div class="mt-2 text-2xl font-bold text-emerald-700 tabular-nums">{{ $cards['current_value'] }}</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Accrued Gain</div>
            <div class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ $cards['accrued_gain'] }}</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Maturity Payout</div>
            <div class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ $cards['maturity_payout'] }}</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Maturing within 30 days --}}
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <h2 class="text-base font-bold text-slate-900 mb-3">Maturing Within 30 Days</h2>
            <div class="divide-y divide-slate-100">
                @forelse ($upcomingFds as $fd)
                    @php $eval = $calculator->evaluateDeposit($fd); @endphp
                    <div class="py-3 flex items-center justify-between gap-4">
                        <div>
                            <div class="font-semibold text-sm text-slate-900">{{ $fd->institution_name }} — {{ $fd->scheme_name ?: $fd->category->label() }}</div>
                            <div class="text-xs text-slate-500">Matures {{ $fd->maturity_date->format('d M Y') }} ({{ $eval['days_to_maturity'] }} days)</div>
                        </div>
                        <div class="text-right">
                            <div class="text-sm font-bold text-emerald-700 tabular-nums">{{ $calculator->formatInr($eval['maturity_payout'], true) }}</div>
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
                <div class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Dedicated Advisor</div>
                <h2 class="mt-1 text-lg font-bold text-slate-900">{{ $advisor->advisor_name }}</h2>
                <p class="text-xs text-slate-500">{{ $advisor->firm_name }}</p>
                @if ($advisor->email)
                    <p class="mt-3 text-xs text-slate-600">{{ $advisor->email }}</p>
                @endif
            </div>

            <div class="flex flex-col gap-2 pt-2">
                @if ($advisor->phone)
                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $advisor->phone) }}"
                        class="w-full text-center py-2 px-3 rounded-xl border border-slate-200 hover:bg-slate-50 text-xs font-semibold text-slate-800">
                        Call Advisor ({{ $advisor->phone }})
                    </a>
                @endif
                @if ($advisor->whatsapp_link)
                    <a href="{{ $advisor->whatsapp_link }}" target="_blank" rel="noopener"
                        class="w-full text-center py-2 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-xs font-semibold text-white">
                        Chat on WhatsApp
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>