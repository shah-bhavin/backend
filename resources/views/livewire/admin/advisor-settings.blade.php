<div class="max-w-3xl space-y-6">
    <div>
        <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900">White-Label Advisor Settings</h1>
        <p class="text-sm text-slate-500">Customize firm branding, contact details, and PDF statement footer for resale or client delivery.</p>
    </div>

    <form wire:submit="save" class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Firm / Brand Name *</label>
                <input wire:model="firm_name" type="text" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-800 focus:outline-none">
                @error('firm_name') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Master Advisor Name *</label>
                <input wire:model="advisor_name" type="text" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-800 focus:outline-none">
                @error('advisor_name') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Phone</label>
                <input wire:model="phone" type="text" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-800 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">WhatsApp (with country code)</label>
                <input wire:model="whatsapp_number" type="text" placeholder="9198XXXXXXXX" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-800 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Support Email</label>
                <input wire:model="email" type="email" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-800 focus:outline-none">
                @error('email') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Firm Logo (Max 2MB)</label>
            <div class="flex items-center gap-4">
                @if ($logo)
                    <img src="{{ $logo->temporaryUrl() }}" class="h-12 w-12 rounded-xl object-cover border border-indigo-100">
                @elseif ($existing_logo_path)
                    <img src="{{ asset('storage/' . ltrim($existing_logo_path, '/')) }}" class="h-12 w-12 rounded-xl object-cover border border-indigo-100">
                @endif
                <input wire:model="logo" type="file" accept="image/*" class="text-xs text-slate-600">
            </div>
            @error('logo') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Office Address</label>
            <textarea wire:model="address" rows="2" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-800 focus:outline-none"></textarea>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Statement Disclaimer</label>
            <textarea wire:model="disclaimer" rows="2" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-800 focus:outline-none"></textarea>
        </div>

        <div class="pt-2 flex justify-end">
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-900 hover:bg-blue-950 text-white text-sm font-bold transition shadow-sm">
                Save Settings
            </button>
        </div>
    </form>
</div>