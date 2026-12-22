@php
$hour = now()->hour;
$greeting = $hour < 12 ? 'GOOD MORNING' : ($hour < 17 ? 'GOOD AFTERNOON' : 'GOOD EVENING' ); $authUser=auth()->user();
    $userName = $authUser?->name ?? 'Investor';

    $sortedRows = collect($rows)->sort(function ($a, $b) use ($sortBy) {
    $fdA = $a['fd'];
    $fdB = $b['fd'];

    return match ($sortBy) {
    'principal_desc' => (float) $fdB->principal_amount <=> (float) $fdA->principal_amount,
        'rate_desc' => (float) $fdB->interest_rate <=> (float) $fdA->interest_rate,
            default => ($fdA->maturity_date?->timestamp ?? 0) <=> ($fdB->maturity_date?->timestamp ?? 0),
                };
                })->values();
                @endphp

                <div class="space-y-4 pb-20">
                    {{-- Top Greeting & Totals Strip --}}
                    <div
                        class="rounded-3xl bg-gradient-to-br from-blue-950 via-indigo-900 to-blue-800 p-4 sm:p-5 text-white shadow-md space-y-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight truncate">
                                    Hi, {{ $userName }}
                                </h1>
                                <div class="mt-0.5 text-[11px] font-bold uppercase tracking-wider text-amber-200">
                                    {{ $isAdmin ? $greeting . ' • ALL CLIENT DEPOSITS' : $greeting }}
                                </div>
                            </div>

                            @php
                            $statementParams = array_filter([
                            'category' => $categoryFilter !== 'all' ? $categoryFilter : null,
                            'institution' => $institutionFilter !== 'all' ? $institutionFilter : null,
                            'maturity' => $maturityFilter !== 'all' ? $maturityFilter : null,
                            'days' => $maturityFilter === 'custom' ? $customMaturityDays : null,
                            'client_id' => ($isAdmin && $clientFilter !== 'all') ? $clientFilter : null,
                            ], fn ($v) => $v !== null && $v !== '');
                            @endphp

                            <div class="flex items-center gap-2 shrink-0">
                                <a href="{{ route('client.statement.pdf', $statementParams) }}" title="Export PDF"
                                    class="px-2.5 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold transition">
                                    PDF
                                </a>
                                <a href="{{ route('client.statement.print', $statementParams) }}" target="_blank"
                                    title="Print View"
                                    class="hidden sm:inline-flex px-2.5 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold transition">
                                    Print
                                </a>
                                <select wire:model.live="sortBy" aria-label="Sort By"
                                    class="rounded-xl bg-white/15 hover:bg-white/20 border border-white/20 text-white text-xs font-bold px-2.5 py-1.5 focus:outline-none cursor-pointer">
                                    <option value="maturity_asc" class="text-slate-900">Sort: Maturity</option>
                                    <option value="principal_desc" class="text-slate-900">Sort: Principal</option>
                                    <option value="rate_desc" class="text-slate-900">Sort: Rate</option>
                                </select>
                            </div>
                        </div>

                        <div
                            class="rounded-2xl bg-white text-slate-900 px-3 py-3 grid grid-cols-3 gap-2 text-center shadow-sm">
                            <div>
                                <div class="text-[11px] font-bold text-slate-500">Total FDs</div>
                                <div class="mt-0.5 text-sm sm:text-base font-extrabold text-indigo-950 tabular-nums">
                                    {{ $summaryFormatted['fd_count'] ?? $sortedRows->count() }}
                                </div>
                            </div>
                            <div class="border-x border-slate-200 px-1">
                                <div class="text-[11px] font-bold text-slate-500">Total Principal</div>
                                <div
                                    class="mt-0.5 text-sm sm:text-base font-extrabold text-indigo-950 tabular-nums truncate">
                                    {{ $summaryFormatted['total_invested'] }}
                                </div>
                            </div>
                            <div>
                                <div class="text-[11px] font-bold text-slate-500">Total Maturity</div>
                                <div
                                    class="mt-0.5 text-sm sm:text-base font-extrabold text-indigo-950 tabular-nums truncate">
                                    {{ $summaryFormatted['maturity_payout'] }}
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Category Filter Chips --}}
                    <div class="flex items-center gap-2 overflow-x-auto pb-1">
                        <button wire:click="$set('categoryFilter', 'all')" type="button"
                            class="px-3.5 py-1.5 rounded-xl text-xs font-bold whitespace-nowrap border transition {{ $categoryFilter === 'all' ? 'bg-indigo-100/80 border-indigo-900 text-indigo-950' : 'bg-white border-slate-300 text-slate-700 hover:bg-slate-50' }}">
                            {{ $categoryFilter === 'all' ? '✓ All' : 'All' }}
                        </button>
                        @foreach ($categories as $cat)
                        <button wire:click="$set('categoryFilter', '{{ $cat->value }}')" type="button"
                            class="px-3.5 py-1.5 rounded-xl text-xs font-bold whitespace-nowrap border transition {{ $categoryFilter === $cat->value ? 'bg-indigo-100/80 border-indigo-900 text-indigo-950' : 'bg-white border-slate-300 text-slate-700 hover:bg-slate-50' }}">
                            {{ $categoryFilter === $cat->value ? '✓ ' . $cat->label() : $cat->label() }}
                        </button>
                        @endforeach
                    </div>

                    {{-- Maturity Filter Chips --}}
                    <div class="flex flex-wrap items-center gap-2">
                        <button wire:click="setMaturityFilter('all')" type="button"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold border {{ $maturityFilter === 'all' ? 'bg-indigo-900 text-white border-indigo-900' : 'bg-white text-slate-700 border-slate-300' }}">
                            All Maturities
                        </button>

                        @foreach ([7 => '7 Days', 15 => '15 Days', 30 => '30 Days'] as $days => $label)
                        <button wire:click="setMaturityFilter('{{ $days }}')" type="button"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold border {{ $maturityFilter === (string) $days ? 'bg-indigo-900 text-white border-indigo-900' : 'bg-white text-slate-700 border-slate-300' }}">
                            {{ $label }} ({{ $maturityCounts[$days] ?? 0 }})
                        </button>
                        @endforeach

                        <button wire:click="setMaturityFilter('custom')" type="button"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold border {{ $maturityFilter === 'custom' ? 'bg-amber-500 text-slate-950 border-amber-500' : 'bg-white text-slate-700 border-slate-300' }}">
                            Custom
                        </button>

                        @if ($maturityFilter === 'custom')
                        <input wire:model.live.debounce.300ms="customMaturityDays" type="number" min="1" max="3650"
                            placeholder="Days (e.g. 60)"
                            class="w-36 rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-bold text-slate-900 bg-white focus:border-indigo-800 focus:outline-none">
                        @endif
                    </div>
                    {{-- Maturity Filter Chips --}}

                    {{-- Admin Client Filter & Institution Filter --}}
                    <div class="space-y-2.5">
                        @if ($isAdmin && isset($clients) && $clients->isNotEmpty())
                        <div class="relative bg-white rounded-2xl border border-slate-300 px-3.5 pt-2 pb-2">
                            <label class="block text-[11px] font-semibold text-slate-500">Filter by Client
                                (Admin)</label>
                            <select wire:model.live="clientFilter"
                                class="w-full bg-transparent text-sm font-bold text-slate-900 focus:outline-none">
                                <option value="all">All Users / Clients</option>
                                @foreach ($clients as $cl)
                                <option value="{{ $cl->id }}">{{ $cl->name }} ({{ $cl->email }})</option>
                                @endforeach
                            </select>
                        </div>
                        @endif

                        <div class="relative bg-white rounded-2xl border border-slate-300 px-3.5 pt-2 pb-2">
                            <label class="block text-[11px] font-semibold text-slate-500">Filter by Bank /
                                Institution</label>
                            <select wire:model.live="institutionFilter"
                                class="w-full bg-transparent text-sm font-bold text-slate-900 focus:outline-none">
                                <option value="all">All Institutions</option>
                                @foreach ($institutions as $inst)
                                <option value="{{ $inst }}">{{ $inst }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- Deposit Cards List --}}
                    <div class="space-y-3.5">
                        @forelse ($sortedRows as $row)
                        @php
                        $fd = $row['fd'];
                        $startTs = $fd->start_date?->timestamp ?? 0;
                        $matTs = $fd->maturity_date?->timestamp ?? 0;
                        $nowTs = now()->timestamp;
                        $totalSpan = max(1, $matTs - $startTs);
                        $elapsedSpan = max(0, min($totalSpan, $nowTs - $startTs));
                        $progressPct = round(($elapsedSpan / $totalSpan) * 100, 1);
                        $completedDays = max(0, (int) now()->diffInDays($fd->start_date, false) * -1);
                        $remainingDays = max(0, (int) now()->diffInDays($fd->maturity_date, false));
                        $ownerName = $fd->user?->name;
                        @endphp
                        <div
                            class="rounded-3xl bg-gradient-to-br from-blue-950 via-indigo-900 to-blue-800 p-4 sm:p-5 text-white shadow-md space-y-3.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-lg sm:text-xl font-extrabold tracking-tight truncate">
                                        {{ $fd->institution_name }}
                                    </div>
                                    <div class="mt-0.5 text-xs font-semibold text-amber-200 truncate">
                                        @if ($isAdmin && $ownerName)
                                        Client: {{ $ownerName }} • {{ $fd->category->label() }}
                                        @else
                                        {{ $fd->category->label() }} • {{ $fd->payout_type->label() }}
                                        @if ($fd->account_number) • #{{ $fd->account_number }} @endif
                                        @endif
                                    </div>
                                </div>

                                <div class="flex items-center gap-1.5 shrink-0">
                                    <button wire:click="openEditModal({{ $fd->id }})" type="button"
                                        class="px-2.5 py-1 rounded-lg bg-white/15 hover:bg-white/25 text-white text-xs font-bold transition">
                                        Edit
                                    </button>
                                    <button wire:click="deleteFd({{ $fd->id }})"
                                        wire:confirm="Delete this Fixed Deposit?" type="button"
                                        class="px-2.5 py-1 rounded-lg bg-amber-400/20 hover:bg-amber-400/30 text-amber-200 text-xs font-bold transition">
                                        Delete
                                    </button>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-y-2.5 gap-x-3">
                                <div>
                                    <div class="text-xs text-indigo-200">Principal Amount</div>
                                    <div class="text-base sm:text-lg font-extrabold tabular-nums">
                                        {{ $row['principal'] }}
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-xs text-indigo-200">Maturity Amount</div>
                                    <div class="text-base sm:text-lg font-extrabold text-amber-300 tabular-nums">
                                        {{ $row['maturity_payout'] }}
                                    </div>
                                </div>

                                <div>
                                    <div class="text-xs text-indigo-200">Annual Interest Rate (%)</div>
                                    <div class="text-sm sm:text-base font-extrabold tabular-nums">
                                        {{ number_format((float) $fd->interest_rate, 2) }}%
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-xs text-indigo-200">Maturity Date</div>
                                    <div class="text-sm sm:text-base font-extrabold tabular-nums">
                                        {{ $fd->maturity_date?->format('Y-m-d') }}
                                    </div>
                                </div>
                            </div>

                            <div>
                                <div class="w-full h-2 rounded-full bg-white/20 overflow-hidden">
                                    <div class="h-full bg-amber-500 rounded-full" style="width: {{ $progressPct }}%">
                                    </div>
                                </div>
                                <div
                                    class="mt-1.5 flex items-center justify-between text-xs text-indigo-100 font-semibold tabular-nums">
                                    <span>Completed: {{ $completedDays }} Days</span>
                                    <span class="text-amber-200 font-bold">
                                        {{ $remainingDays === 0 ? 'Completed' : 'Remaining: ' . $remainingDays . ' Days'
                                        }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        @empty
                        <div
                            class="bg-white rounded-3xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                            No Fixed Deposits found. Tap "+ Add your deposit details" below to create one.
                        </div>
                        @endforelse
                    </div>

                    {{-- Bottom Sticky CTA Button --}}
                    <div
                        class="fixed bottom-0 inset-x-0 z-20 bg-white/95 backdrop-blur border-t border-slate-200 px-4 py-3">
                        <div class="max-w-5xl mx-auto">
                            <button wire:click="openCreateModal" type="button"
                                class="w-full h-12 rounded-full bg-indigo-900 hover:bg-blue-950 text-white text-sm sm:text-base font-extrabold shadow-md transition flex items-center justify-center gap-2">
                                <span>+ Add your deposit details</span>
                            </button>
                        </div>
                    </div>

                    {{-- Add / Edit FD Modal --}}
                    @if ($showFormModal)
                    <div wire:key="fd-form-modal-{{ $editingId ?? 'new' }}" x-data="{
                init() { document.body.classList.add('overflow-hidden'); },
                destroy() { document.body.classList.remove('overflow-hidden'); }
            }" class="!mt-0 fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-3 sm:p-4 overflow-hidden">

                        <div
                            class="bg-white rounded-3xl border border-slate-200 max-w-2xl w-full max-h-[92vh] shadow-2xl flex flex-col overflow-hidden">
                            {{-- Modal Header --}}
                            <div
                                class="px-5 sm:px-6 py-4 border-b border-slate-200 bg-white flex items-center justify-between shrink-0">
                                <div>
                                    <h2 class="text-base sm:text-lg font-extrabold text-slate-900">
                                        {{ $editingId ? 'Edit Deposit Details' : 'Deposit Details' }}
                                    </h2>
                                    <p class="text-[11px] text-slate-500">Please enter your deposit information</p>
                                </div>
                                <button wire:click="$set('showFormModal', false)" type="button" aria-label="Close modal"
                                    class="h-9 w-9 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-lg flex items-center justify-center transition">
                                    &times;
                                </button>
                            </div>

                            {{-- Scrollable Modal Body --}}
                            <div class="p-5 sm:p-6 overflow-y-auto flex-1 space-y-4">
                                @if ($this->livePreview)
                                <div
                                    class="rounded-2xl bg-indigo-50 border border-indigo-200 p-3.5 grid grid-cols-3 gap-3 text-xs">
                                    <div>
                                        <div class="text-indigo-800/80 font-semibold">Maturity Date</div>
                                        <div class="font-extrabold text-indigo-950 text-sm">{{
                                            $this->livePreview['maturity_date'] }}</div>
                                    </div>
                                    <div>
                                        <div class="text-indigo-800/80 font-semibold">Estimated Interest</div>
                                        <div class="font-extrabold text-amber-700 text-sm tabular-nums">{{
                                            $this->livePreview['total_interest'] }}</div>
                                    </div>
                                    <div>
                                        <div class="text-indigo-800/80 font-semibold">Maturity Payout</div>
                                        <div class="font-extrabold text-indigo-950 text-sm tabular-nums">{{
                                            $this->livePreview['maturity_amount'] }}</div>
                                    </div>
                                </div>
                                @endif

                                <form wire:submit="saveFd" id="fd-modal-form" class="space-y-3.5">
                                    @if ($isAdmin && isset($clients) && $clients->isNotEmpty())
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-600 mb-1">Select Client /
                                            User *</label>
                                        <select wire:model="selected_user_id"
                                            class="w-full rounded-2xl border border-slate-300 px-3.5 py-2.5 text-sm font-semibold text-slate-900 bg-white focus:border-indigo-800 focus:outline-none">
                                            @foreach ($clients as $cl)
                                            <option value="{{ $cl->id }}">{{ $cl->name }} ({{ $cl->email }})</option>
                                            @endforeach
                                        </select>
                                        @error('selected_user_id') <p class="text-xs text-rose-600 mt-1">{{ $message }}
                                        </p> @enderror
                                    </div>
                                    @endif

                                    <div>
                                        <label class="block text-xs font-semibold text-slate-600 mb-1">Bank Name
                                            *</label>
                                        <input wire:model="institution_name" type="text" placeholder="Bank Name *"
                                            class="w-full rounded-2xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-800 focus:outline-none">
                                        @error('institution_name') <p class="text-xs text-rose-600 mt-1">{{ $message }}
                                        </p> @enderror
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-600 mb-1">Account
                                                Number</label>
                                            <input wire:model="account_number" type="text" placeholder="Account Number"
                                                class="w-full rounded-2xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-800 focus:outline-none">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-600 mb-1">Scheme
                                                Name</label>
                                            <input wire:model="scheme_name" type="text" placeholder="Scheme Name"
                                                class="w-full rounded-2xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-800 focus:outline-none">
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-600 mb-1">Principle
                                                Amount *</label>
                                            <input wire:model.live.debounce.250ms="principal_amount" type="number"
                                                step="0.01" placeholder="Principle Amount *"
                                                class="w-full rounded-2xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-800 focus:outline-none">
                                            @error('principal_amount') <p class="text-xs text-rose-600 mt-1">{{ $message
                                                }}</p> @enderror
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-600 mb-1">Annual
                                                Interest Rate (%) *</label>
                                            <input wire:model.live.debounce.250ms="interest_rate" type="number"
                                                step="0.01" placeholder="Annual Interest Rate (%)"
                                                class="w-full rounded-2xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-800 focus:outline-none">
                                            @error('interest_rate') <p class="text-xs text-rose-600 mt-1">{{ $message }}
                                            </p> @enderror
                                        </div>
                                    </div>

                                    {{-- Issue Date + Maturity Date side-by-side --}}
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-600 mb-1">Issue Date
                                                *</label>
                                            <input wire:model.live="start_date" type="date"
                                                class="w-full rounded-2xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-800 focus:outline-none">
                                            @error('start_date') <p class="text-xs text-rose-600 mt-1">{{ $message }}
                                            </p> @enderror
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-600 mb-1">Maturity Date
                                                *</label>
                                            <input wire:model.live="maturity_date" type="date"
                                                class="w-full rounded-2xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-800 focus:outline-none">
                                            @error('maturity_date') <p class="text-xs text-rose-600 mt-1">{{ $message }}
                                            </p> @enderror
                                        </div>
                                    </div>

                                    {{-- Maturity Amount (Auto-calculated + Directly Editable & Saved) --}}
                                    <div>
                                        <div class="flex items-center justify-between mb-1">
                                            <label class="block text-xs font-semibold text-indigo-900">Maturity Amount
                                                *</label>
                                            @if (! $useAutoMaturity)
                                            <button wire:click="autoCalculateMaturityAmount" type="button"
                                                class="text-[11px] font-bold text-amber-700 hover:underline">
                                                Auto-calculate
                                            </button>
                                            @endif
                                        </div>
                                        <input wire:model.live.debounce.300ms="maturity_amount" type="number"
                                            step="0.01" placeholder="Maturity Amount"
                                            class="w-full rounded-2xl border-2 {{ ! $useAutoMaturity ? 'border-amber-500' : 'border-indigo-800' }} px-3.5 py-2.5 text-sm font-bold text-slate-900 focus:outline-none">
                                        <div class="mt-1 flex items-center gap-1.5 text-[11px] font-semibold">
                                            @if (! $useAutoMaturity)
                                            <span class="text-amber-700">● Custom amount active — saving will store this
                                                exact value</span>
                                            @else
                                            <span class="text-indigo-800">ⓘ Auto-calculated — edit here to set a custom
                                                maturity amount</span>
                                            @endif
                                        </div>
                                        @error('maturity_amount') <p class="text-xs text-rose-600 mt-1">{{ $message }}
                                        </p> @enderror
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-600 mb-1">Deposit Type
                                                *</label>
                                            <select wire:model.live="category"
                                                class="w-full rounded-2xl border border-slate-300 px-3.5 py-2.5 text-sm font-semibold bg-white focus:border-indigo-800 focus:outline-none">
                                                @foreach ($categories as $cat)
                                                <option value="{{ $cat->value }}">{{ $cat->label() }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-600 mb-1">Payout
                                                Type</label>
                                            <select wire:model.live="payout_type"
                                                class="w-full rounded-2xl border border-slate-300 px-3.5 py-2.5 text-sm font-semibold bg-white focus:border-indigo-800 focus:outline-none">
                                                @foreach ($payoutTypes as $pt)
                                                <option value="{{ $pt->value }}">{{ $pt->label() }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label
                                                class="block text-xs font-semibold text-slate-600 mb-1">Compounding</label>
                                            <select wire:model.live="compounding_frequency"
                                                class="w-full rounded-2xl border border-slate-300 px-3.5 py-2.5 text-sm font-semibold bg-white focus:border-indigo-800 focus:outline-none">
                                                @foreach ($compoundingOptions as $co)
                                                <option value="{{ $co->value }}">{{ $co->label() }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-600 mb-1">Payout
                                                Frequency</label>
                                            <select wire:model="payout_frequency"
                                                class="w-full rounded-2xl border border-slate-300 px-3.5 py-2.5 text-sm font-semibold bg-white focus:border-indigo-800 focus:outline-none">
                                                @foreach ($payoutFrequencies as $pf)
                                                <option value="{{ $pf->value }}">{{ $pf->label() }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-slate-600 mb-1">Nominee
                                            Name</label>
                                        <input wire:model="nominee_name" type="text" placeholder="Nominee Name"
                                            class="w-full rounded-2xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-800 focus:outline-none">
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-slate-600 mb-1">Notes</label>
                                        <textarea wire:model="notes" rows="2" placeholder="Notes"
                                            class="w-full rounded-2xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-800 focus:outline-none"></textarea>
                                    </div>
                                </form>
                            </div>

                            {{-- Modal Footer --}}
                            <div
                                class="px-5 sm:px-6 py-3.5 border-t border-slate-200 bg-slate-50 grid grid-cols-2 gap-3 shrink-0">
                                <button wire:click="$set('showFormModal', false)" type="button"
                                    class="h-11 rounded-2xl border border-slate-300 bg-white text-sm font-bold text-slate-700 hover:bg-slate-50 transition">
                                    Cancel
                                </button>
                                <button wire:click="saveFd" type="button"
                                    class="h-11 rounded-2xl bg-indigo-900 hover:bg-blue-950 text-white text-sm font-extrabold shadow-sm transition">
                                    {{ $editingId ? 'UPDATE' : 'SAVE' }}
                                </button>
                            </div>
                        </div>
                    </div>
                    @endif




















                    @php
                $rawWhatsapp = $advisor->whatsapp_number
                ?? $advisor->whatsapp
                ?? $advisor->phone
                ?? '';
                $whatsappDigits = preg_replace('/\D+/', '', (string) $rawWhatsapp);
                if (strlen($whatsappDigits) === 10) {
                $whatsappDigits = '91' . $whatsappDigits;
                }

                $maturityText = match ($maturityFilter ?? 'all') {
                '7' => 'within 7 days',
                '15' => 'within 15 days',
                '30' => 'within 30 days',
                'custom' => !empty($customMaturityDays) ? "within {$customMaturityDays} days" : 'all maturities',
                default => 'all maturities',
                };

                $waMessage = "Hello Admin, I need assistance regarding my FD portfolio.\n"
                . "Client: {$userName}\n"
                . "Category: " . ($categoryFilter === 'all' ? 'All' : $categoryFilter) . "\n"
                . "Bank: " . ($institutionFilter === 'all' ? 'All' : $institutionFilter) . "\n"
                . "Maturity: {$maturityText}";

                $waUrl = $whatsappDigits !== ''
                ? 'https://wa.me/' . $whatsappDigits . '?text=' . urlencode($waMessage)
                : '#';
                @endphp

                    {{-- Bottom Sticky CTA Bar + WhatsApp Popup --}}
                    <div x-data="{ openWaModal: false }"
                        class="fixed bottom-0 inset-x-0 z-20 bg-white/95 backdrop-blur border-t border-slate-200 px-4 py-2.5">
                        <div class="max-w-5xl mx-auto space-y-2">
                            <button wire:click="openCreateModal" type="button"
                                class="w-full h-11 rounded-full bg-indigo-900 hover:bg-blue-950 text-white text-sm sm:text-base font-extrabold shadow-md transition flex items-center justify-center gap-2">
                                <span>+ Add your deposit details</span>
                            </button>

                            <button @click="openWaModal = true" type="button"
                                class="w-full h-10 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-extrabold shadow-sm transition flex items-center justify-center gap-2">
                                <span>Contact To admin</span>
                            </button>
                        </div>

                        {{-- WhatsApp Popup Modal --}}
                        <div x-show="openWaModal" x-cloak
                            class="!mt-0 fixed inset-0 z-50 bg-slate-900/60 flex items-end sm:items-center justify-center p-3 sm:p-4"
                            @keydown.escape.window="openWaModal = false">
                            <div @click.outside="openWaModal = false"
                                class="bg-white rounded-3xl border border-slate-200 max-w-md w-full p-5 shadow-2xl space-y-4">
                                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                                    <div>
                                        <h3 class="text-base font-extrabold text-slate-900">Contact To admin</h3>
                                        <p class="text-xs text-slate-500">Send your current FD filter details on
                                            WhatsApp</p>
                                    </div>
                                    <button @click="openWaModal = false" type="button" aria-label="Close popup"
                                        class="h-8 w-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold flex items-center justify-center">
                                        &times;
                                    </button>
                                </div>

                                <div
                                    class="rounded-2xl bg-slate-50 border border-slate-200 p-3 text-xs text-slate-700 whitespace-pre-line">
                                    {{ $waMessage }}</div>

                                @if ($whatsappDigits !== '')
                                <div class="grid grid-cols-2 gap-2.5">
                                    <button @click="openWaModal = false" type="button"
                                        class="h-10 rounded-2xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50">
                                        Cancel
                                    </button>
                                    <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer"
                                        class="h-10 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold flex items-center justify-center">
                                        Open WhatsApp
                                    </a>
                                </div>
                                @else
                                <div
                                    class="rounded-2xl bg-amber-50 border border-amber-200 p-3 text-xs text-amber-900 font-semibold">
                                    Advisor WhatsApp number is not configured yet. Please update it in Advisor Settings.
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
















                