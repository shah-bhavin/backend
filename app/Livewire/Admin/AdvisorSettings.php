<?php

namespace App\Livewire\Admin;

use App\Models\AdvisorSetting;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
#[Title('Advisor White-Label Settings')]
class AdvisorSettings extends Component
{
    use WithFileUploads;

    public string $firm_name = '';
    public string $advisor_name = '';
    public string $phone = '';
    public string $whatsapp_number = '';
    public string $email = '';
    public string $address = '';
    public string $disclaimer = '';
    public $logo = null;
    public ?string $existing_logo_path = null;

    public function mount(): void
    {
        $setting = AdvisorSetting::current();

        $this->firm_name = $setting->firm_name;
        $this->advisor_name = $setting->advisor_name;
        $this->phone = (string) $setting->phone;
        $this->whatsapp_number = (string) $setting->whatsapp_number;
        $this->email = (string) $setting->email;
        $this->address = (string) $setting->address;
        $this->disclaimer = (string) $setting->disclaimer;
        $this->existing_logo_path = $setting->logo_path;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'firm_name' => ['required', 'string', 'max:180'],
            'advisor_name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:25'],
            'whatsapp_number' => ['nullable', 'string', 'max:25'],
            'email' => ['nullable', 'email', 'max:190'],
            'address' => ['nullable', 'string', 'max:1000'],
            'disclaimer' => ['nullable', 'string', 'max:1000'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ]);

        $setting = AdvisorSetting::query()->first() ?? new AdvisorSetting();

        $logoPath = $setting->logo_path;
        if ($this->logo) {
            $logoPath = $this->logo->store('branding', 'public');
        }

        $setting->fill([
            'firm_name' => $validated['firm_name'],
            'advisor_name' => $validated['advisor_name'],
            'phone' => $validated['phone'] ?: null,
            'whatsapp_number' => preg_replace('/\D+/', '', (string) $validated['whatsapp_number']) ?: null,
            'email' => $validated['email'] ?: null,
            'address' => $validated['address'] ?: null,
            'disclaimer' => $validated['disclaimer'] ?: null,
            'logo_path' => $logoPath,
        ])->save();

        $this->existing_logo_path = $setting->logo_path;
        $this->logo = null;

        session()->flash('status', 'White-label advisor settings saved.');
    }

    public function render(): View
    {
        return view('livewire.admin.advisor-settings');
    }
}