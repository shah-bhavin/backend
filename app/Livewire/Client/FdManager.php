<?php

namespace App\Livewire\Client;

use App\Enums\CompoundingFrequency;
use App\Enums\FdCategory;
use App\Enums\PayoutFrequency;
use App\Enums\PayoutType;
use App\Models\FixedDeposit;
use App\Models\User;
use App\Services\FdCalculationService;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class FdManager extends Component
{
    public ?int $targetClientId = null;

    public string $categoryFilter = 'all';
    public string $institutionFilter = 'all';

    public bool $showFormModal = false;
    public ?int $editingId = null;

    public string $institution_name = '';
    public string $scheme_name = '';
    public string $account_number = '';
    public string $category = 'bank_fd';
    public string $payout_type = 'cumulative';
    public string $compounding_frequency = 'quarterly';
    public string $payout_frequency = 'at_maturity';
    public string $principal_amount = '';
    public string $interest_rate = '';
    public string $start_date = '';
    public int $tenure_months = 12;
    public int $tenure_days = 0;
    public string $nominee_name = '';
    public string $notes = '';

    public function mount(?int $targetClientId = null): void
    {
        $this->targetClientId = $targetClientId;
        $this->start_date = now()->toDateString();
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->showFormModal = true;
    }

    public function openEditModal(int $fdId): void
    {
        $fd = $this->scopedQuery()->findOrFail($fdId);

        $this->editingId = $fd->id;
        $this->institution_name = $fd->institution_name;
        $this->scheme_name = (string) $fd->scheme_name;
        $this->account_number = (string) $fd->account_number;
        $this->category = $fd->category->value;
        $this->payout_type = $fd->payout_type->value;
        $this->compounding_frequency = $fd->compounding_frequency->value;
        $this->payout_frequency = $fd->payout_frequency->value;
        $this->principal_amount = (string) $fd->principal_amount;
        $this->interest_rate = (string) $fd->interest_rate;
        $this->start_date = $fd->start_date->toDateString();
        $this->tenure_months = (int) $fd->tenure_months;
        $this->tenure_days = (int) $fd->tenure_days;
        $this->nominee_name = (string) $fd->nominee_name;
        $this->notes = (string) $fd->notes;

        $this->showFormModal = true;
    }

    public function saveFd(): void
    {
        $validated = $this->validate([
            'institution_name' => ['required', 'string', 'max:160'],
            'scheme_name' => ['nullable', 'string', 'max:160'],
            'account_number' => ['nullable', 'string', 'max:100'],
            'category' => ['required', 'in:bank_fd,corporate_fd,post_office'],
            'payout_type' => ['required', 'in:cumulative,non_cumulative'],
            'compounding_frequency' => ['required', 'in:simple,monthly,quarterly'],
            'payout_frequency' => ['required', 'in:at_maturity,monthly,quarterly,half_yearly,yearly'],
            'principal_amount' => ['required', 'numeric', 'min:1', 'max:999999999999.99'],
            'interest_rate' => ['required', 'numeric', 'min:0', 'max:99.99'],
            'start_date' => ['required', 'date'],
            'tenure_months' => ['required', 'integer', 'min:0', 'max:600'],
            'tenure_days' => ['required', 'integer', 'min:0', 'max:3650'],
            'nominee_name' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ((int) $validated['tenure_months'] === 0 && (int) $validated['tenure_days'] === 0) {
            $this->addError('tenure_months', 'Provide at least 1 month or 1 day of tenure.');
            return;
        }

        $payload = [
            ...$validated,
            'scheme_name' => $validated['scheme_name'] ?: null,
            'account_number' => $validated['account_number'] ?: null,
            'nominee_name' => $validated['nominee_name'] ?: null,
            'notes' => $validated['notes'] ?: null,
        ];

        if ($this->editingId) {
            $fd = $this->scopedQuery()->findOrFail($this->editingId);
            $fd->update($payload);
            session()->flash('status', 'Fixed Deposit updated.');
        } else {
            $ownerId = $this->resolveOwnerId();
            FixedDeposit::query()->create([
                'user_id' => $ownerId,
                ...$payload,
            ]);
            session()->flash('status', 'Fixed Deposit added.');
        }

        $this->showFormModal = false;
        $this->resetForm();
    }

    public function deleteFd(int $fdId): void
    {
        $fd = $this->scopedQuery()->findOrFail($fdId);
        $fd->delete();
        session()->flash('status', 'Fixed Deposit deleted.');
    }

    public function render(FdCalculationService $calculator): View
    {
        $allOwnerFds = $this->scopedQuery()->orderBy('maturity_date')->get();
        $institutions = $allOwnerFds->pluck('institution_name')->unique()->sort()->values();

        $filtered = $allOwnerFds->filter(function (FixedDeposit $fd) {
            if ($this->categoryFilter !== 'all' && $fd->category->value !== $this->categoryFilter) {
                return false;
            }
            if ($this->institutionFilter !== 'all' && $fd->institution_name !== $this->institutionFilter) {
                return false;
            }
            return true;
        })->values();

        $summary = $calculator->summarizePortfolio($filtered);

        $livePreview = null;
        if ($this->showFormModal && is_numeric($this->principal_amount) && is_numeric($this->interest_rate) && $this->start_date) {
            $schedule = $calculator->computeSchedule([
                'principal_amount' => (float) $this->principal_amount,
                'interest_rate' => (float) $this->interest_rate,
                'start_date' => $this->start_date,
                'tenure_months' => (int) $this->tenure_months,
                'tenure_days' => (int) $this->tenure_days,
                'payout_type' => PayoutType::tryFrom($this->payout_type) ?? PayoutType::Cumulative,
                'compounding_frequency' => CompoundingFrequency::tryFrom($this->compounding_frequency) ?? CompoundingFrequency::Quarterly,
            ]);

            $livePreview = [
                'maturity_date' => $schedule['maturity_date']->format('d M Y'),
                'maturity_amount' => $calculator->formatInr($schedule['maturity_amount'], true),
                'total_interest' => $calculator->formatInr($schedule['total_interest'], true),
            ];
        }

        $rows = $filtered->map(function (FixedDeposit $fd) use ($calculator): array {
            $eval = $calculator->evaluateDeposit($fd);
            return [
                'fd' => $fd,
                'principal' => $calculator->formatInr((float) $fd->principal_amount, true),
                'current_value' => $calculator->formatInr($eval['current_value'], true),
                'accrued_gain' => $calculator->formatInr($eval['accrued_gain'], true),
                'maturity_payout' => $calculator->formatInr($eval['maturity_payout'], true),
                'days_to_maturity' => $eval['days_to_maturity'],
            ];
        });

        $owner = $this->targetClientId ? User::findOrFail($this->targetClientId) : auth()->user();

        return view('livewire.client.fd-manager', [
            'owner' => $owner,
            'isAdminOverride' => (bool) $this->targetClientId,
            'categories' => FdCategory::cases(),
            'payoutTypes' => PayoutType::cases(),
            'compoundingOptions' => CompoundingFrequency::cases(),
            'payoutFrequencies' => PayoutFrequency::cases(),
            'institutions' => $institutions,
            'summaryFormatted' => [
                'total_invested' => $calculator->formatInr($summary['total_invested'], true),
                'current_value' => $calculator->formatInr($summary['current_value'], true),
                'accrued_gain' => $calculator->formatInr($summary['accrued_gain'], true),
                'maturity_payout' => $calculator->formatInr($summary['maturity_payout'], true),
            ],
            'rows' => $rows,
            'livePreview' => $livePreview,
        ]);
    }

    private function scopedQuery()
    {
        return FixedDeposit::query()->where('user_id', $this->resolveOwnerId());
    }

    private function resolveOwnerId(): int
    {
        if ($this->targetClientId) {
            return User::query()->findOrFail($this->targetClientId)->id;
        }

        return (int) auth()->id();
    }

    private function resetForm(): void
    {
        $this->reset([
            'editingId',
            'institution_name',
            'scheme_name',
            'account_number',
            'nominee_name',
            'notes',
        ]);
        $this->category = 'bank_fd';
        $this->payout_type = 'cumulative';
        $this->compounding_frequency = 'quarterly';
        $this->payout_frequency = 'at_maturity';
        $this->principal_amount = '';
        $this->interest_rate = '';
        $this->start_date = now()->toDateString();
        $this->tenure_months = 12;
        $this->tenure_days = 0;
    }
}