<?php

namespace App\Livewire\Admin;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\FdCalculationService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Client Directory')]
class ClientsIndex extends Component
{
    use WithPagination;

    public string $search = '';
    public bool $showOnboardModal = false;

    public string $name = '';
    public string $email = '';
    public string $phone = '';
    public string $password = '';
    public string $notes = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function openOnboardModal(): void
    {
        $this->reset(['name', 'email', 'phone', 'password', 'notes']);
        $this->password = Str::random(10);
        $this->showOnboardModal = true;
    }

    public function createClient(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:25'],
            'password' => ['required', 'string', 'min:8'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?: null,
            'password' => Hash::make($validated['password']),
            'role' => UserRole::Client->value,
            'is_active' => true,
            'notes' => $validated['notes'] ?: null,
        ]);

        $this->showOnboardModal = false;
        session()->flash('status', 'Client onboarded successfully.');
    }

    public function toggleActive(int $clientId): void
    {
        $client = User::query()
            ->where('role', UserRole::Client->value)
            ->findOrFail($clientId);

        $client->update(['is_active' => ! $client->is_active]);
    }

    public function render(FdCalculationService $calculator): View
    {
        $clients = User::query()
            ->where('role', UserRole::Client->value)
            ->with('fixedDeposits')
            ->when($this->search !== '', function ($q) {
                $term = '%' . $this->search . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('phone', 'like', $term);
                });
            })
            ->latest()
            ->paginate(10);

        $rows = $clients->getCollection()->map(function (User $client) use ($calculator): array {
            $summary = $calculator->summarizePortfolio($client->fixedDeposits);
            $phoneDigits = preg_replace('/\D+/', '', (string) $client->phone);

            $waSummary = sprintf(
                "Hello %s, here is your FD summary: Invested %s | Current Value %s | Maturity Payout %s.",
                $client->name,
                $calculator->formatInr($summary['total_invested'], true),
                $calculator->formatInr($summary['current_value'], true),
                $calculator->formatInr($summary['maturity_payout'], true)
            );

            return [
                'client' => $client,
                'fd_count' => $summary['fd_count'],
                'invested_formatted' => $calculator->formatInr($summary['total_invested'], true),
                'current_formatted' => $calculator->formatInr($summary['current_value'], true),
                'maturity_formatted' => $calculator->formatInr($summary['maturity_payout'], true),
                'whatsapp_url' => $phoneDigits ? 'https://wa.me/' . $phoneDigits . '?text=' . urlencode($waSummary) : null,
                'mailto_url' => $client->email ? 'mailto:' . $client->email . '?subject=' . rawurlencode('Your FD Portfolio Summary') . '&body=' . rawurlencode($waSummary) : null,
            ];
        });

        return view('livewire.admin.clients-index', [
            'clients' => $clients,
            'rows' => $rows,
        ]);
    }
}