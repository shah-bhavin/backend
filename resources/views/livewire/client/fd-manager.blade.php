<div class="space-y-6">
    @if ($isAdminOverride)
    <div
        class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 flex flex-wrap items-center justify-between gap-2 text-xs sm:text-sm text-amber-950">
        <span><strong>Admin Override Mode:</strong> Managing Fixed Deposits for <strong>{{ $owner->name }}</strong> ({{ $owner->email }})</span>
        <a href="{{ route('admin.clients') }}" class="font-bold text-indigo-900 underline">Back to Clients</a>
    </div>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900">
                {{ $isAdminOverride ? $owner->name . "'s FD Portfolio" : 'My Fixed Deposits' }}
            </h1>
            <p class="text-sm text-slate-500">Filter by category or institution, and add or update FD entries.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if (! $isAdminOverride)
            <a href="{{ route('client.statement.print', ['category' => $categoryFilter]) }}" target="_blank"
                class="px-3.5 py-2 rounded-xl border border-indigo-200 bg-white hover:bg-indigo-50 text-indigo-950 text-xs sm:text-sm font-bold transition">
                Print View
            </a>
            <a href="{{ route('client.statement.pdf', ['category' => $categoryFilter]) }}"
                class="px-3.5 py-2 rounded-xl bg-amber-100 hover:bg-amber-200 text-amber-950 text-xs sm:text-sm font-extrabold transition">
                Download PDF
            </a>
            @endif
            <button wire:click="openCreateModal" type="button"
                class="px-4 py-2 rounded-xl bg-indigo-900 hover:bg-blue-950 text-white text-xs sm:text-sm font-bold transition shadow-sm">
                + Add your deposit details
            </button>
        </div>
    </div>

    {{-- Filtered Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs text-slate-400 font-bold uppercase">Total Invested</div>
            <div class="mt-1 text-xl font-extrabold text-slate-900 tabular-nums">{{ $summaryFormatted['total_invested'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs text-slate-400 font-bold uppercase">Current Value</div>
            <div class="mt-1 text-xl font-extrabold text-indigo-900 tabular-nums">{{ $summaryFormatted['current_value'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs text-slate-400 font-bold uppercase">Accrued Gain</div>
            <div class="mt-1 text-xl font-extrabold text-amber-600 tabular-nums">{{ $summaryFormatted['accrued_gain'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs text-slate-400 font-bold uppercase">Maturity Payout</div>
            <div class="mt-1 text-xl font-extrabold text-indigo-950 tabular-nums">{{ $summaryFormatted['maturity_payout'] }}</div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex flex-wrap items-center gap-3">
        <div class="flex flex-wrap gap-1.5">
            <button wire:click="$set('categoryFilter', 'all')" type="button"
                class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ $categoryFilter === 'all' ? 'bg-indigo-900 text-white' : 'bg-indigo-50/70 text-indigo-950 hover:bg-indigo-100' }}">
                All
            </button>
            @foreach ($categories as $cat)
            <button wire:click="$set('categoryFilter', '{{ $cat->value }}')" type="button"
                class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ $categoryFilter === $cat->value ? 'bg-indigo-900 text-white' : 'bg-indigo-50/70 text-indigo-950 hover:bg-indigo-100' }}">
                {{ $cat->label() }}
            </button>
            @endforeach
        </div>

        <select wire:model.live="institutionFilter"
            class="ml-auto rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-bold text-slate-700 bg-white focus:border-indigo-800 focus:outline-none">
            <option value="all">All Institutions</option>
            @foreach ($institutions as $inst)
            <option value="{{ $inst }}">{{ $inst }}</option>
            @endforeach
        </select>
    </div>

    {{-- Flutter-Style Deposit Cards Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @forelse ($rows as $row)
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
            @endphp
            <div class="rounded-2xl bg-gradient-to-br from-blue-950 to-indigo-900 p-5 text-white shadow-sm space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-lg font-extrabold tracking-tight">{{ $fd->institution_name }}</div>
                        <div class="text-xs text-indigo-200">
                            {{ $fd->category->label() }} • {{ $fd->payout_type->label() }}
                            @if ($fd->account_number) • #{{ $fd->account_number }} @endif
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button wire:click="openEditModal({{ $fd->id }})" type="button"
                            class="px-2.5 py-1 rounded-lg bg-white/15 hover:bg-white/25 text-white text-xs font-bold transition">
                            Edit
                        </button>
                        <button wire:click="deleteFd({{ $fd->id }})" wire:confirm="Delete this Fixed Deposit?" type="button"
                            class="px-2.5 py-1 rounded-lg bg-amber-400/20 hover:bg-amber-400/30 text-amber-200 text-xs font-bold transition">
                            Delete
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 text-sm">
                    <div>
                        <div class="text-[11px] text-indigo-200">Principal Amount</div>
                        <div class="text-base font-extrabold tabular-nums">{{ $row['principal'] }}</div>
                    </div>
                    <div class="text-right">
                        <div class="text-[11px] text-indigo-200">Maturity Amount</div>
                        <div class="text-base font-extrabold text-amber-300 tabular-nums">{{ $row['maturity_payout'] }}</div>
                    </div>
                    <div>
                        <div class="text-[11px] text-indigo-200">Rate &amp; Tenure</div>
                        <div class="text-xs font-bold tabular-nums">{{ number_format((float) $fd->interest_rate, 2) }}% p.a. • {{ $fd->tenure_months }}m {{ $fd->tenure_days }}d</div>
                    </div>
                    <div class="text-right">
                        <div class="text-[11px] text-indigo-200">Maturity Date</div>
                        <div class="text-xs font-bold tabular-nums">{{ $fd->maturity_date->format('d M Y') }}</div>
                    </div>
                </div>

                <div>
                    <div class="w-full h-2 rounded-full bg-white/20 overflow-hidden">
                        <div class="h-full bg-amber-500 rounded-full" style="width: {{ $progressPct }}%"></div>
                    </div>
                    <div class="mt-1.5 flex items-center justify-between text-[11px] text-indigo-100 font-medium">
                        <span>Completed: {{ $completedDays }} Days</span>
                        <span class="font-bold text-amber-200">
                            {{ $remainingDays === 0 ? 'Completed' : 'Remaining: ' . $remainingDays . ' Days' }}
                        </span>
                    </div>
                </div>
            </div>
        @empty
            <div class="md:col-span-2 bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                No Fixed Deposits found for the selected filter.
            </div>
        @endforelse
    </div>

    {{-- Add / Edit FD Modal --}}
    @if ($showFormModal)
    <div class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-2xl border border-slate-200 max-w-2xl w-full p-6 shadow-xl space-y-4 my-8">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-extrabold text-slate-900">{{ $editingId ? 'Edit Fixed Deposit' : 'Add Fixed Deposit' }}</h2>
                <button wire:click="$set('showFormModal', false)" type="button"
                    class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
            </div>

            @if ($livePreview)
            <div class="rounded-xl bg-indigo-50 border border-indigo-200 p-3.5 grid grid-cols-3 gap-3 text-xs">
                <div>
                    <div class="text-indigo-800/80 font-semibold">Maturity Date</div>
                    <div class="font-extrabold text-indigo-950 text-sm">{{ $livePreview['maturity_date'] }}</div>
                </div>
                <div>
                    <div class="text-indigo-800/80 font-semibold">Estimated Interest</div>
                    <div class="font-extrabold text-amber-700 text-sm tabular-nums">{{ $livePreview['total_interest'] }}</div>
                </div>
                <div>
                    <div class="text-indigo-800/80 font-semibold">Maturity Payout</div>
                    <div class="font-extrabold text-indigo-950 text-sm tabular-nums">{{ $livePreview['maturity_amount'] }}</div>
                </div>
            </div>
            @endif

            <form wire:submit="saveFd" class="space-y-3.5">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Institution / Bank *</label>
                        <input wire:model="institution_name" type="text" placeholder="HDFC Bank"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-indigo-800 focus:outline-none">
                        @error('institution_name') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Scheme</label>
                        <input wire:model="scheme_name" type="text" placeholder="Regular / Tax Saver"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-indigo-800 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Folio / Account No</label>
                        <input wire:model="account_number" type="text"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-indigo-800 focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Category *</label>
                        <select wire:model="category"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:border-indigo-800 focus:outline-none">
                            @foreach ($categories as $cat)
                            <option value="{{ $cat->value }}">{{ $cat->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Payout Type *</label>
                        <select wire:model="payout_type"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:border-indigo-800 focus:outline-none">
                            @foreach ($payoutTypes as $pt)
                            <option value="{{ $pt->value }}">{{ $pt->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Compounding *</label>
                        <select wire:model="compounding_frequency"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:border-indigo-800 focus:outline-none">
                            @foreach ($compoundingOptions as $co)
                            <option value="{{ $co->value }}">{{ $co->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Payout Freq *</label>
                        <select wire:model="payout_frequency"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:border-indigo-800 focus:outline-none">
                            @foreach ($payoutFrequencies as $pf)
                            <option value="{{ $pf->value }}">{{ $pf->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Principal (₹) *</label>
                        <input wire:model.live.debounce.250ms="principal_amount" type="number" step="0.01"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-indigo-800 focus:outline-none">
                        @error('principal_amount') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Interest Rate (%) *</label>
                        <input wire:model.live.debounce.250ms="interest_rate" type="number" step="0.01"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-indigo-800 focus:outline-none">
                        @error('interest_rate') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Start Date *</label>
                        <input wire:model.live="start_date" type="date"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-indigo-800 focus:outline-none">
                        @error('start_date') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Months</label>
                            <input wire:model.live.debounce.250ms="tenure_months" type="number" min="0"
                                class="w-full rounded-xl border border-slate-300 px-2.5 py-2 text-sm focus:border-indigo-800 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Days</label>
                            <input wire:model.live.debounce.250ms="tenure_days" type="number" min="0"
                                class="w-full rounded-xl border border-slate-300 px-2.5 py-2 text-sm focus:border-indigo-800 focus:outline-none">
                        </div>
                    </div>
                </div>
                @error('tenure_months') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Nominee</label>
                        <input wire:model="nominee_name" type="text"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-indigo-800 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Notes</label>
                        <input wire:model="notes" type="text"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-indigo-800 focus:outline-none">
                    </div>
                </div>

                <div class="pt-2 flex justify-end gap-2">
                    <button wire:click="$set('showFormModal', false)" type="button"
                        class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700">
                        Cancel
                    </button>
                    <button type="submit"
                        class="px-4 py-2 rounded-xl bg-indigo-900 hover:bg-blue-950 text-white text-xs font-bold">
                        {{ $editingId ? 'Update FD' : 'Save FD' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>