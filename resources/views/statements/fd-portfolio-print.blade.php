<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Print Statement — {{ $client->name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 p-4 sm:p-8">
    <div class="max-w-5xl mx-auto mb-4 flex items-center justify-between no-print">
        <a href="{{ route('client.fds') }}" class="px-4 py-2 rounded-xl bg-white border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">
            &larr; Back to My FDs
        </a>
        <div class="flex gap-2">
            <a href="{{ route('client.statement.pdf', ['category' => $categoryFilter]) }}"
                class="px-4 py-2 rounded-xl bg-white border border-slate-300 text-xs font-semibold text-slate-800 hover:bg-slate-50">
                Download PDF
            </a>
            <button onclick="window.print()" type="button"
                class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                Print Statement
            </button>
        </div>
    </div>

    <div class="max-w-5xl mx-auto bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 border-b-2 border-emerald-600 pb-4">
            <div class="flex items-start gap-3">
                @if ($logoFilePath)
                    <img src="{{ asset('storage/' . ltrim($advisor->logo_path, '/')) }}" alt="{{ $advisor->firm_name }}" class="h-12 w-12 rounded-xl object-cover border border-slate-200">
                @endif
                <div>
                    <h1 class="text-xl font-bold text-slate-900">{{ $advisor->firm_name }}</h1>
                    <p class="text-xs text-slate-500">Advisor: {{ $advisor->advisor_name }}</p>
                    @if ($advisor->phone || $advisor->email)
                        <p class="text-xs text-slate-500">{{ $advisor->phone }}{{ ($advisor->phone && $advisor->email) ? ' • ' : '' }}{{ $advisor->email }}</p>
                    @endif
                </div>
            </div>
            <div class="sm:text-right">
                <div class="text-sm font-bold uppercase tracking-wider text-emerald-700">FD Portfolio Statement</div>
                <div class="text-xs text-slate-500">Generated: {{ $generatedAt->format('d M Y, h:i A') }}</div>
                <div class="text-xs text-slate-500">Client: <strong>{{ $client->name }}</strong></div>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="rounded-xl border border-slate-200 p-3.5">
                <div class="text-[10px] font-bold uppercase text-slate-400">Total Invested</div>
                <div class="mt-1 text-base font-bold text-slate-900 tabular-nums">{{ $summaryFormatted['total_invested'] }}</div>
            </div>
            <div class="rounded-xl border border-slate-200 p-3.5">
                <div class="text-[10px] font-bold uppercase text-slate-400">Current Value</div>
                <div class="mt-1 text-base font-bold text-emerald-700 tabular-nums">{{ $summaryFormatted['current_value'] }}</div>
            </div>
            <div class="rounded-xl border border-slate-200 p-3.5">
                <div class="text-[10px] font-bold uppercase text-slate-400">Accrued Gain</div>
                <div class="mt-1 text-base font-bold text-slate-900 tabular-nums">{{ $summaryFormatted['accrued_gain'] }}</div>
            </div>
            <div class="rounded-xl border border-slate-200 p-3.5">
                <div class="text-[10px] font-bold uppercase text-slate-400">Maturity Payout</div>
                <div class="mt-1 text-base font-bold text-slate-900 tabular-nums">{{ $summaryFormatted['maturity_payout'] }}</div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase text-slate-500">
                        <th class="py-2.5 px-3">Institution</th>
                        <th class="py-2.5 px-3">Category / Payout</th>
                        <th class="py-2.5 px-3 text-right">Principal</th>
                        <th class="py-2.5 px-3 text-right">Rate</th>
                        <th class="py-2.5 px-3">Maturity Date</th>
                        <th class="py-2.5 px-3 text-right">Current Value</th>
                        <th class="py-2.5 px-3 text-right">Maturity Payout</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($items as $row)
                        @php $fd = $row['fd']; @endphp
                        <tr>
                            <td class="py-2.5 px-3 font-semibold text-slate-900">{{ $fd->institution_name }}</td>
                            <td class="py-2.5 px-3 text-slate-600">{{ $fd->category->label() }} • {{ $fd->payout_type->label() }}</td>
                            <td class="py-2.5 px-3 text-right tabular-nums">{{ $row['principal_fmt'] }}</td>
                            <td class="py-2.5 px-3 text-right tabular-nums">{{ number_format((float) $fd->interest_rate, 2) }}%</td>
                            <td class="py-2.5 px-3 whitespace-nowrap">{{ $fd->maturity_date->format('d M Y') }}</td>
                            <td class="py-2.5 px-3 text-right tabular-nums font-bold text-emerald-700">{{ $row['current_value_fmt'] }}</td>
                            <td class="py-2.5 px-3 text-right tabular-nums font-bold text-slate-900">{{ $row['maturity_payout_fmt'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-6 text-center text-slate-500">No deposits found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($advisor->address || $advisor->disclaimer)
            <div class="pt-4 border-t border-slate-200 text-xs text-slate-500 space-y-1">
                @if ($advisor->address)
                    <p><strong>Office:</strong> {{ $advisor->address }}</p>
                @endif
                @if ($advisor->disclaimer)
                    <p>{{ $advisor->disclaimer }}</p>
                @endif
            </div>
        @endif
    </div>
</body>
</html>