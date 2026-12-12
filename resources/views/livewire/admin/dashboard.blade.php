<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900">Master Advisor Overview</h1>
            <p class="text-sm text-slate-500">Firm-wide Fixed Deposit AUM, accruals, and upcoming maturity pipeline.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.clients') }}" class="px-4 py-2 rounded-xl bg-indigo-900 hover:bg-blue-950 text-white text-sm font-bold transition shadow-sm">
                + Manage Clients & FDs
            </a>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-gradient-to-br from-blue-950 to-indigo-900 rounded-2xl p-5 text-white shadow-sm">
            <div class="text-xs font-bold uppercase tracking-wider text-indigo-200">Firm-Wide AUM (Invested)</div>
            <div class="mt-2 text-2xl font-extrabold tabular-nums">{{ $kpis['total_invested'] }}</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Current Accrued Value</div>
            <div class="mt-2 text-2xl font-extrabold text-indigo-900 tabular-nums">{{ $kpis['current_value'] }}</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Total Accrued Gain</div>
            <div class="mt-2 text-2xl font-extrabold text-amber-600 tabular-nums">{{ $kpis['accrued_gain'] }}</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Active Clients</div>
            <div class="mt-2 text-2xl font-extrabold text-slate-900 tabular-nums">{{ $kpis['active_clients'] }}</div>
        </div>
    </div>

    {{-- Maturity Pipeline Alerts (7 / 15 / 30 days) --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Maturity Pipeline Alerts</h2>
                <p class="text-xs text-slate-500">Deposits approaching maturity—dispatch reminders or plan renewals early.</p>
            </div>

            <div class="inline-flex rounded-xl bg-slate-100 p-1 text-xs font-bold">
                <button wire:click="setAlertWindow(7)" type="button"
                    class="px-3 py-1.5 rounded-lg transition {{ $alertWindow === 7 ? 'bg-indigo-900 text-white shadow-sm' : 'text-slate-600 hover:text-indigo-900' }}">
                    7 Days ({{ $kpis['count_7'] }})
                </button>
                <button wire:click="setAlertWindow(15)" type="button"
                    class="px-3 py-1.5 rounded-lg transition {{ $alertWindow === 15 ? 'bg-indigo-900 text-white shadow-sm' : 'text-slate-600 hover:text-indigo-900' }}">
                    15 Days ({{ $kpis['count_15'] }})
                </button>
                <button wire:click="setAlertWindow(30)" type="button"
                    class="px-3 py-1.5 rounded-lg transition {{ $alertWindow === 30 ? 'bg-indigo-900 text-white shadow-sm' : 'text-slate-600 hover:text-indigo-900' }}">
                    30 Days ({{ $kpis['count_30'] }})
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 bg-indigo-50/50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-4">Client</th>
                        <th class="py-3 px-4">Institution & Scheme</th>
                        <th class="py-3 px-4">Principal</th>
                        <th class="py-3 px-4">Maturity Date</th>
                        <th class="py-3 px-4">Maturity Payout</th>
                        <th class="py-3 px-4 text-right">1-Click Dispatch</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse ($pipelineRows as $row)
                        @php $fd = $row['fd']; @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-900">{{ $fd->client?->name }}</div>
                                <div class="text-xs text-slate-500">{{ $fd->client?->phone ?: $fd->client?->email }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-slate-800">{{ $fd->institution_name }}</div>
                                <div class="text-xs text-slate-500">{{ $fd->category->label() }} • {{ $fd->account_number ?: 'No Ref' }}</div>
                            </td>
                            <td class="py-3.5 px-4 tabular-nums font-semibold text-slate-800">{{ $row['principal_formatted'] }}</td>
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-slate-800">{{ $fd->maturity_date->format('d M Y') }}</div>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">
                                    {{ $row['days_left'] }}d left
                                </span>
                            </td>
                            <td class="py-3.5 px-4 tabular-nums font-extrabold text-indigo-900">{{ $row['maturity_payout_formatted'] }}</td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-2">
                                @if ($row['whatsapp_url'])
                                    <a href="{{ $row['whatsapp_url'] }}" target="_blank" rel="noopener"
                                        class="inline-flex items-center px-2.5 py-1.5 rounded-lg bg-amber-100 text-amber-900 hover:bg-amber-200 text-xs font-bold">
                                        WhatsApp
                                    </a>
                                @endif
                                <a href="{{ route('admin.clients.override', $fd->user_id) }}"
                                    class="inline-flex items-center px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-100 text-xs font-semibold">
                                    Inspect
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 px-4 text-center text-sm text-slate-500">
                                No Fixed Deposits maturing within the next {{ $alertWindow }} days.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>