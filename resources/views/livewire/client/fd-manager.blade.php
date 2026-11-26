<div class="space-y-6">
    @if ($isAdminOverride)
    <div
        class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 flex flex-wrap items-center justify-between gap-2 text-xs sm:text-sm text-amber-900">
        <span><strong>Admin Override Mode:</strong> Managing Fixed Deposits for <strong>{{ $owner->name }}</strong> ({{
            $owner->email }})</span>
        <a href="{{ route('admin.clients') }}" class="font-semibold underline">Back to Clients</a>
    </div>
    @endif
    @if (! $isAdminOverride)
    <a href="{{ route('client.statement.print', ['category' => $categoryFilter]) }}" target="_blank"
        class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-800 text-sm font-semibold transition">
        Print View
    </a>
    <a href="{{ route('client.statement.pdf', ['category' => $categoryFilter]) }}"
        class="px-3.5 py-2 rounded-xl border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-sm font-semibold transition">
        Download PDF
    </a>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">
                {{ $isAdminOverride ? $owner->name . "'s FD Portfolio" : 'My Fixed Deposits' }}
            </h1>
            <p class="text-sm text-slate-500">Filter by category or institution, and add or update FD entries.</p>
        </div>
        <button wire:click="openCreateModal" type="button"
            class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition">
            + Add Fixed Deposit
        </button>
    </div>

    {{-- Filtered Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs text-slate-400 font-semibold uppercase">Total Invested</div>
            <div class="mt-1 text-xl font-bold text-slate-900 tabular-nums">{{ $summaryFormatted['total_invested'] }}
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs text-slate-400 font-semibold uppercase">Current Value</div>
            <div class="mt-1 text-xl font-bold text-emerald-700 tabular-nums">{{ $summaryFormatted['current_value'] }}
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs text-slate-400 font-semibold uppercase">Accrued Gain</div>
            <div class="mt-1 text-xl font-bold text-slate-900 tabular-nums">{{ $summaryFormatted['accrued_gain'] }}
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="text-xs text-slate-400 font-semibold uppercase">Maturity Payout</div>
            <div class="mt-1 text-xl font-bold text-slate-900 tabular-nums">{{ $summaryFormatted['maturity_payout'] }}
            </div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex flex-wrap items-center gap-3">
        <div class="flex flex-wrap gap-1.5">
            <button wire:click="$set('categoryFilter', 'all')" type="button"
                class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ $categoryFilter === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                All
            </button>
            @foreach ($categories as $cat)
            <button wire:click="$set('categoryFilter', '{{ $cat->value }}')" type="button"
                class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ $categoryFilter === $cat->value ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                {{ $cat->label() }}
            </button>
            @endforeach
        </div>

        <select wire:model.live="institutionFilter"
            class="ml-auto rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white">
            <option value="all">All Institutions</option>
            @foreach ($institutions as $inst)
            <option value="{{ $inst }}">{{ $inst }}</option>
            @endforeach
        </select>
    </div>

    {{-- FD Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr
                        class="border-b border-slate-100 bg-slate-50/60 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-4">Institution / Scheme</th>
                        <th class="py-3 px-4">Principal</th>
                        <th class="py-3 px-4">Rate & Tenure</th>
                        <th class="py-3 px-4">Current Value</th>
                        <th class="py-3 px-4">Maturity</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse ($rows as $row)
                    @php $fd = $row['fd']; @endphp
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-3.5 px-4">
                            <div class="font-semibold text-slate-900">{{ $fd->institution_name }}</div>
                            <div class="text-xs text-slate-500">
                                {{ $fd->category->label() }} • {{ $fd->payout_type->label() }}
                                @if ($fd->account_number) • #{{ $fd->account_number }} @endif
                            </div>
                        </td>
                        <td class="py-3.5 px-4 tabular-nums font-medium text-slate-800">{{ $row['principal'] }}</td>
                        <td class="py-3.5 px-4 text-xs text-slate-600">
                            <div class="font-semibold text-slate-800">{{ number_format((float) $fd->interest_rate, 2)
                                }}% p.a.</div>
                            <div>{{ $fd->tenure_months }}m {{ $fd->tenure_days }}d</div>
                        </td>
                        <td class="py-3.5 px-4 tabular-nums">
                            <div class="font-bold text-emerald-700">{{ $row['current_value'] }}</div>
                            <div class="text-[11px] text-slate-500">+{{ $row['accrued_gain'] }}</div>
                        </td>
                        <td class="py-3.5 px-4 tabular-nums">
                            <div class="font-semibold text-slate-900">{{ $row['maturity_payout'] }}</div>
                            <div class="text-[11px] text-slate-500">{{ $fd->maturity_date->format('d M Y') }}</div>
                        </td>
                        <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-1.5">
                            <button wire:click="openEditModal({{ $fd->id }})" type="button"
                                class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-100 text-xs font-semibold">
                                Edit
                            </button>
                            <button wire:click="deleteFd({{ $fd->id }})" wire:confirm="Delete this Fixed Deposit?"
                                type="button"
                                class="px-2.5 py-1.5 rounded-lg bg-rose-50 text-rose-700 hover:bg-rose-100 text-xs font-semibold">
                                Delete
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-8 px-4 text-center text-sm text-slate-500">No Fixed Deposits found for
                            the selected filter.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Add / Edit FD Modal --}}
    @if ($showFormModal)
    <div class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-2xl border border-slate-200 max-w-2xl w-full p-6 shadow-xl space-y-4 my-8">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">{{ $editingId ? 'Edit Fixed Deposit' : 'Add Fixed
                    Deposit' }}</h2>
                <button wire:click="$set('showFormModal', false)" type="button"
                    class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
            </div>

            @if ($livePreview)
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-3.5 grid grid-cols-3 gap-3 text-xs">
                <div>
                    <div class="text-emerald-800/70 font-medium">Maturity Date</div>
                    <div class="font-bold text-emerald-950 text-sm">{{ $livePreview['maturity_date'] }}</div>
                </div>
                <div>
                    <div class="text-emerald-800/70 font-medium">Estimated Interest</div>
                    <div class="font-bold text-emerald-950 text-sm tabular-nums">{{ $livePreview['total_interest'] }}
                    </div>
                </div>
                <div>
                    <div class="text-emerald-800/70 font-medium">Maturity Payout</div>
                    <div class="font-bold text-emerald-950 text-sm tabular-nums">{{ $livePreview['maturity_amount'] }}
                    </div>
                </div>
            </div>
            @endif

            <form wire:submit="saveFd" class="space-y-3.5">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Institution / Bank *</label>
                        <input wire:model="institution_name" type="text" placeholder="HDFC Bank"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        @error('institution_name') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Scheme</label>
                        <input wire:model="scheme_name" type="text" placeholder="Regular / Tax Saver"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Folio / Account No</label>
                        <input wire:model="account_number" type="text"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Category *</label>
                        <select wire:model="category"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                            @foreach ($categories as $cat)
                            <option value="{{ $cat->value }}">{{ $cat->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Payout Type *</label>
                        <select wire:model="payout_type"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                            @foreach ($payoutTypes as $pt)
                            <option value="{{ $pt->value }}">{{ $pt->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Compounding *</label>
                        <select wire:model="compounding_frequency"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                            @foreach ($compoundingOptions as $co)
                            <option value="{{ $co->value }}">{{ $co->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Payout Freq *</label>
                        <select wire:model="payout_frequency"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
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
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        @error('principal_amount') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Interest Rate (%) *</label>
                        <input wire:model.live.debounce.250ms="interest_rate" type="number" step="0.01"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        @error('interest_rate') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Start Date *</label>
                        <input wire:model.live="start_date" type="date"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        @error('start_date') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Months</label>
                            <input wire:model.live.debounce.250ms="tenure_months" type="number" min="0"
                                class="w-full rounded-xl border border-slate-300 px-2.5 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Days</label>
                            <input wire:model.live.debounce.250ms="tenure_days" type="number" min="0"
                                class="w-full rounded-xl border border-slate-300 px-2.5 py-2 text-sm">
                        </div>
                    </div>
                </div>
                @error('tenure_months') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Nominee</label>
                        <input wire:model="nominee_name" type="text"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Notes</label>
                        <input wire:model="notes" type="text"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>

                <div class="pt-2 flex justify-end gap-2">
                    <button wire:click="$set('showFormModal', false)" type="button"
                        class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700">
                        Cancel
                    </button>
                    <button type="submit"
                        class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                        {{ $editingId ? 'Update FD' : 'Save FD' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>