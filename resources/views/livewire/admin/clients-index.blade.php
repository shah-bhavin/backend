<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900">Client Directory</h1>
            <p class="text-sm text-slate-500">Onboard clients, dispatch 1-click summaries, or override any client
                portfolio.</p>
        </div>
        <button wire:click="openOnboardModal" type="button"
            class="px-4 py-2 rounded-xl bg-indigo-900 hover:bg-blue-950 text-white text-sm font-bold transition shadow-sm">
            + Onboard Client
        </button>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <input wire:model.live.debounce.300ms="search" type="text"
            placeholder="Search client by name, email, or phone..."
            class="w-full sm:w-96 rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-800 focus:outline-none">
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr
                        class="border-b border-slate-100 bg-indigo-50/50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-4">Client</th>
                        <th class="py-3 px-4">FDs</th>
                        <th class="py-3 px-4">Invested</th>
                        <th class="py-3 px-4">Current Value</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse ($rows as $row)
                    @php $c = $row['client']; @endphp
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-3.5 px-4">
                            <div class="font-bold text-slate-900">{{ $c->name }}</div>
                            <div class="text-xs text-slate-500">{{ $c->email }} • {{ $c->phone ?: 'No phone' }}</div>
                        </td>
                        <td class="py-3.5 px-4 tabular-nums font-semibold">{{ $row['fd_count'] }}</td>
                        <td class="py-3.5 px-4 tabular-nums font-semibold text-slate-800">{{ $row['invested_formatted']
                            }}</td>
                        <td class="py-3.5 px-4 tabular-nums font-extrabold text-indigo-900">{{ $row['current_formatted']
                            }}</td>
                        <td class="py-3.5 px-4">
                            <button wire:click="toggleActive({{ $c->id }})" type="button"
                                class="px-2.5 py-1 rounded-full text-xs font-bold {{ $c->is_active ? 'bg-indigo-100 text-indigo-900' : 'bg-slate-200 text-slate-600' }}">
                                {{ $c->is_active ? 'Active' : 'Inactive' }}
                            </button>
                        </td>
                        <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-1.5">
                            <a href="{{ route('admin.clients.override', $c->id) }}"
                                class="inline-flex items-center px-2.5 py-1.5 rounded-lg bg-blue-950 text-white hover:bg-indigo-900 text-xs font-semibold">
                                Admin Override
                            </a>
                            <a href="{{ route('admin.clients.statement.pdf', $c->id) }}"
                                class="inline-flex items-center px-2.5 py-1.5 rounded-lg border border-indigo-200 bg-indigo-50 text-indigo-900 hover:bg-indigo-100 text-xs font-semibold">
                                PDF
                            </a>
                            @if ($row['whatsapp_url'])
                            <a href="{{ $row['whatsapp_url'] }}" target="_blank" rel="noopener"
                                class="inline-flex items-center px-2.5 py-1.5 rounded-lg bg-amber-100 text-amber-900 hover:bg-amber-200 text-xs font-semibold">
                                WA
                            </a>
                            @endif
                            @if ($row['mailto_url'])
                            <a href="{{ $row['mailto_url'] }}"
                                class="inline-flex items-center px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-100 text-xs font-semibold">
                                Email
                            </a>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-8 px-4 text-center text-sm text-slate-500">No clients found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100">
            {{ $clients->links() }}
        </div>
    </div>

    {{-- Onboard Client Modal --}}
    @if ($showOnboardModal)
    <div class="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl border border-slate-200 max-w-md w-full p-6 shadow-xl space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-extrabold text-slate-900">Onboard New Client</h2>
                <button wire:click="$set('showOnboardModal', false)" type="button"
                    class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
            </div>

            <form wire:submit="createClient" class="space-y-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Full Name *</label>
                    <input wire:model="name" type="text"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-indigo-800 focus:outline-none">
                    @error('name') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Email *</label>
                    <input wire:model="email" type="email"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-indigo-800 focus:outline-none">
                    @error('email') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Phone / WhatsApp</label>
                    <input wire:model="phone" type="text" placeholder="9198XXXXXXXX"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-indigo-800 focus:outline-none">
                    @error('phone') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Initial Password *</label>
                    <input wire:model="password" type="text"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono focus:border-indigo-800 focus:outline-none">
                    @error('password') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Advisor Notes</label>
                    <textarea wire:model="notes" rows="2"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-indigo-800 focus:outline-none"></textarea>
                </div>

                <div class="pt-2 flex justify-end gap-2">
                    <button wire:click="$set('showOnboardModal', false)" type="button"
                        class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700">
                        Cancel
                    </button>
                    <button type="submit"
                        class="px-4 py-2 rounded-xl bg-indigo-900 hover:bg-blue-950 text-white text-xs font-bold">
                        Create Client
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>