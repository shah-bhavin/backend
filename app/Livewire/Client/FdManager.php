<?php

namespace App\Livewire\Client;

use App\Enums\CompoundingFrequency;
use App\Enums\FdCategory;
use App\Enums\PayoutFrequency;
use App\Enums\PayoutType;
use App\Models\AdvisorSetting;
use App\Models\FixedDeposit;
use App\Models\User;
use App\Services\FdCalculationService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class FdManager extends Component
{
    public string $categoryFilter = 'all';
    public string $institutionFilter = 'all';
    public string $clientFilter = 'all';
    public string $sortBy = 'maturity_asc';

    public bool $showFormModal = false;
    public ?int $editingId = null;

    // Form fields
    public ?int $selected_user_id = null;
    public string $institution_name = '';
    public ?string $scheme_name = null;
    public ?string $account_number = null;
    public string $category = 'bank_fd';
    public string $payout_type = 'cumulative';
    public string $compounding_frequency = 'quarterly';
    public string $payout_frequency = 'at_maturity';
    public string $principal_amount = '';
    public string $interest_rate = '';
    public string $start_date = '';
    public string $maturity_date = '';
    public int $tenure_months = 12;
    public int $tenure_days = 0;
    public string $maturity_amount = '';
    public bool $useAutoMaturity = true;
    public ?string $nominee_name = null;
    public ?string $notes = null;
    public string $maturityFilter = 'all'; // all | 7 | 15 | 30 | custom
    public ?int $customMaturityDays = null;

    public function mount(): void
    {
        $this->start_date = now()->toDateString();
        $this->maturity_date = now()->addMonthsNoOverflow(12)->toDateString();
        $this->selected_user_id = Auth::id();
    }

    public function setMaturityFilter(string $filter): void
    {
        $this->maturityFilter = $filter;

        if ($filter !== 'custom') {
            $this->customMaturityDays = null;
        }
    }

    private function applyMaturityFilter($query)
    {
        $today = now()->startOfDay();

        return match ($this->maturityFilter) {
            '7' => $query->whereBetween('maturity_date', [$today->toDateString(), $today->copy()->addDays(7)->toDateString()]),
            '15' => $query->whereBetween('maturity_date', [$today->toDateString(), $today->copy()->addDays(15)->toDateString()]),
            '30' => $query->whereBetween('maturity_date', [$today->toDateString(), $today->copy()->addDays(30)->toDateString()]),
            'custom' => $this->customMaturityDays && $this->customMaturityDays > 0
                ? $query->whereBetween('maturity_date', [
                    $today->toDateString(),
                    $today->copy()->addDays((int) $this->customMaturityDays)->toDateString(),
                ])
                : $query,
            default => $query,
        };
    }

    public function getIsAdminProperty(): bool
    {
        $user = Auth::user();
        return $user && method_exists($user, 'isAdmin') && $user->isAdmin();
    }

    public function openCreateModal(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->institution_name = '';
        $this->scheme_name = null;
        $this->account_number = null;
        $this->category = FdCategory::BankFd->value ?? 'bank_fd';
        $this->payout_type = PayoutType::Cumulative->value;
        $this->compounding_frequency = CompoundingFrequency::Quarterly->value;
        $this->payout_frequency = PayoutFrequency::AtMaturity->value;
        $this->principal_amount = '';
        $this->interest_rate = '';
        $this->start_date = now()->toDateString();
        $this->maturity_date = now()->addMonthsNoOverflow(12)->toDateString();
        $this->tenure_months = 12;
        $this->tenure_days = 0;
        $this->maturity_amount = '';
        $this->useAutoMaturity = true;
        $this->nominee_name = null;
        $this->notes = null;

        if ($this->isAdmin) {
            $firstClient = User::where('role', 'client')->orderBy('name')->first();
            $this->selected_user_id = $firstClient?->id ?? Auth::id();
        } else {
            $this->selected_user_id = Auth::id();
        }

        $this->showFormModal = true;
    }

    public function openEditModal(int $id, FdCalculationService $calculator): void
    {
        $this->resetValidation();
        $fd = $this->findAuthorizedFd($id);

        $this->editingId = $fd->id;
        $this->selected_user_id = $fd->user_id;
        $this->institution_name = $fd->institution_name;
        $this->scheme_name = $fd->scheme_name;
        $this->account_number = $fd->account_number;
        $this->category = $fd->category->value;
        $this->payout_type = $fd->payout_type->value;
        $this->compounding_frequency = $fd->compounding_frequency->value;
        $this->payout_frequency = $fd->payout_frequency->value;
        $this->principal_amount = (string) $fd->principal_amount;
        $this->interest_rate = (string) $fd->interest_rate;
        $this->start_date = $fd->start_date->toDateString();
        $this->maturity_date = $fd->maturity_date->toDateString();
        $this->tenure_months = (int) $fd->tenure_months;
        $this->tenure_days = (int) $fd->tenure_days;
        $this->maturity_amount = $fd->maturity_amount !== null ? (string) $fd->maturity_amount : '';
        $this->nominee_name = $fd->nominee_name;
        $this->notes = $fd->notes;

        $computed = $calculator->computeSchedule([
            'start_date' => $this->start_date,
            'tenure_months' => $this->tenure_months,
            'tenure_days' => $this->tenure_days,
            'principal_amount' => (float) $this->principal_amount,
            'interest_rate' => (float) $this->interest_rate,
            'payout_type' => $this->payout_type,
            'compounding_frequency' => $this->compounding_frequency,
        ]);

        // If saved maturity amount differs from calculated or was explicitly set, keep manual mode active
        $this->useAutoMaturity = $this->maturity_amount === ''
            || abs((float) $this->maturity_amount - (float) $computed['maturity_amount']) <= 0.01;

        $this->showFormModal = true;
    }

    public function updatedStartDate(FdCalculationService $calculator): void
    {
        if (! empty($this->start_date) && ! empty($this->maturity_date)) {
            $tenure = $calculator->computeTenureFromDates($this->start_date, $this->maturity_date);
            $this->tenure_months = $tenure['tenure_months'];
            $this->tenure_days = $tenure['tenure_days'];
        }
        $this->recalculateAutoMaturityAmount($calculator);
    }

    public function updatedMaturityDate(FdCalculationService $calculator): void
    {
        if (! empty($this->start_date) && ! empty($this->maturity_date)) {
            $tenure = $calculator->computeTenureFromDates($this->start_date, $this->maturity_date);
            $this->tenure_months = $tenure['tenure_months'];
            $this->tenure_days = $tenure['tenure_days'];
        }
        $this->recalculateAutoMaturityAmount($calculator);
    }

    public function updatedPrincipalAmount(FdCalculationService $calculator): void
    {
        $this->recalculateAutoMaturityAmount($calculator);
    }

    public function updatedInterestRate(FdCalculationService $calculator): void
    {
        $this->recalculateAutoMaturityAmount($calculator);
    }

    public function updatedCategory(FdCalculationService $calculator): void
    {
        $this->recalculateAutoMaturityAmount($calculator);
    }

    public function updatedPayoutType(FdCalculationService $calculator): void
    {
        $this->recalculateAutoMaturityAmount($calculator);
    }

    public function updatedCompoundingFrequency(FdCalculationService $calculator): void
    {
        $this->recalculateAutoMaturityAmount($calculator);
    }

    public function updatedMaturityAmount($value): void
    {
        $this->useAutoMaturity = false;
    }

    public function autoCalculateMaturityAmount(FdCalculationService $calculator): void
    {
        $this->useAutoMaturity = true;
        $this->recalculateAutoMaturityAmount($calculator);
    }

    private function recalculateAutoMaturityAmount(FdCalculationService $calculator): void
    {
        if (! $this->useAutoMaturity || empty($this->start_date)) {
            return;
        }

        $principal = (float) $this->principal_amount;
        $rate = (float) $this->interest_rate;

        if ($principal <= 0) {
            $this->maturity_amount = '';
            return;
        }

        $tenure = ! empty($this->maturity_date)
            ? $calculator->computeTenureFromDates($this->start_date, $this->maturity_date)
            : ['tenure_months' => max(0, (int) $this->tenure_months), 'tenure_days' => max(0, (int) $this->tenure_days)];

        $schedule = $calculator->computeSchedule([
            'start_date' => $this->start_date,
            'tenure_months' => $tenure['tenure_months'],
            'tenure_days' => $tenure['tenure_days'],
            'principal_amount' => $principal,
            'interest_rate' => max(0.0, $rate),
            'payout_type' => $this->payout_type,
            'compounding_frequency' => $this->compounding_frequency,
        ]);

        $this->maturity_amount = number_format((float) $schedule['maturity_amount'], 2, '.', '');
    }

    public function saveFd(FdCalculationService $calculator): void
    {
        $rules = [
            'institution_name' => ['required', 'string', 'max:150'],
            'scheme_name' => ['nullable', 'string', 'max:150'],
            'account_number' => ['nullable', 'string', 'max:100'],
            'category' => ['required', 'string'],
            'payout_type' => ['required', 'string'],
            'compounding_frequency' => ['required', 'string'],
            'payout_frequency' => ['required', 'string'],
            'principal_amount' => ['required', 'numeric', 'min:1'],
            'interest_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'start_date' => ['required', 'date'],
            'maturity_date' => ['required', 'date', 'after_or_equal:start_date'],
            'maturity_amount' => ['nullable', 'numeric', 'min:0'],
            'nominee_name' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];

        if ($this->isAdmin) {
            $rules['selected_user_id'] = ['required', 'exists:users,id'];
        }

        $this->validate($rules);

        $tenure = $calculator->computeTenureFromDates($this->start_date, $this->maturity_date);
        $this->tenure_months = $tenure['tenure_months'];
        $this->tenure_days = $tenure['tenure_days'];

        $schedule = $calculator->computeSchedule([
            'start_date' => $this->start_date,
            'tenure_months' => $this->tenure_months,
            'tenure_days' => $this->tenure_days,
            'principal_amount' => (float) $this->principal_amount,
            'interest_rate' => (float) $this->interest_rate,
            'payout_type' => $this->payout_type,
            'compounding_frequency' => $this->compounding_frequency,
        ]);

        // $hasExplicitMaturity = trim((string) $this->maturity_amount) !== '';
        // $finalMaturityAmount = $hasExplicitMaturity
        //     ? round((float) $this->maturity_amount, 2)
        //     : round((float) $schedule['maturity_amount'], 2);

        // Always save the maturity amount entered by the user.
        // Calculate only when the field is empty.

        $enteredMaturityAmount = trim((string) $this->maturity_amount);

        if ($enteredMaturityAmount !== '') {
            $finalMaturityAmount = round((float) $enteredMaturityAmount, 2);
        } else {
            $finalMaturityAmount = round((float) $schedule['maturity_amount'], 2);
        }

        $ownerId = $this->isAdmin ? (int) $this->selected_user_id : (int) Auth::id();

        $payload = [
            'user_id' => $ownerId,
            'institution_name' => trim($this->institution_name),
            'scheme_name' => $this->scheme_name ? trim($this->scheme_name) : null,
            'account_number' => $this->account_number ? trim($this->account_number) : null,
            'category' => $this->category,
            'payout_type' => $this->payout_type,
            'compounding_frequency' => $this->compounding_frequency,
            'payout_frequency' => $this->payout_frequency,
            'principal_amount' => round((float) $this->principal_amount, 2),
            'interest_rate' => (float) $this->interest_rate,
            'start_date' => Carbon::parse($this->start_date)->toDateString(),
            'maturity_date' => Carbon::parse($this->maturity_date)->toDateString(),
            'tenure_months' => $this->tenure_months,
            'tenure_days' => $this->tenure_days,
            'maturity_amount' => $finalMaturityAmount,
            'nominee_name' => $this->nominee_name ? trim($this->nominee_name) : null,
            'notes' => $this->notes ? trim($this->notes) : null,
        ];

        if ($this->editingId) {
            $fd = $this->findAuthorizedFd($this->editingId);
            $fd->update($payload);
            session()->flash('status', 'Fixed Deposit updated successfully.');
        } else {
            FixedDeposit::create($payload);
            session()->flash('status', 'Fixed Deposit added successfully.');
        }

        $this->showFormModal = false;
        $this->editingId = null;
    }

    public function deleteFd(int $id): void
    {
        $fd = $this->findAuthorizedFd($id);
        $fd->delete();
        session()->flash('status', 'Fixed Deposit deleted.');
    }

    private function findAuthorizedFd(int $id): FixedDeposit
    {
        $query = FixedDeposit::query()->whereKey($id);
        if (! $this->isAdmin) {
            $query->where('user_id', Auth::id());
        }
        return $query->firstOrFail();
    }

    public function getLivePreviewProperty(): ?array
    {
        $principal = (float) $this->principal_amount;
        $rate = (float) $this->interest_rate;

        if ($principal <= 0 || empty($this->start_date) || empty($this->maturity_date)) {
            return null;
        }

        $calculator = app(FdCalculationService::class);
        $tenure = $calculator->computeTenureFromDates($this->start_date, $this->maturity_date);
        $schedule = $calculator->computeSchedule([
            'start_date' => $this->start_date,
            'tenure_months' => $tenure['tenure_months'],
            'tenure_days' => $tenure['tenure_days'],
            'principal_amount' => $principal,
            'interest_rate' => max(0.0, $rate),
            'payout_type' => $this->payout_type,
            'compounding_frequency' => $this->compounding_frequency,
        ]);

        $effectiveMaturity = trim((string) $this->maturity_amount) !== ''
            ? round((float) $this->maturity_amount, 2)
            : round((float) $schedule['maturity_amount'], 2);

        $effectiveInterest = max(0.0, round($effectiveMaturity - $principal, 2));

        return [
            'maturity_date' => Carbon::parse($this->maturity_date)->format('d M Y'),
            'total_interest' => $calculator->formatInr($effectiveInterest, true),
            'maturity_amount' => $calculator->formatInr($effectiveMaturity, true),
        ];
    }

    // public function render(FdCalculationService $calculator)
    // {
    //     $baseQuery = FixedDeposit::query()->with('user:id,name,email');
    //     $baseQuery = $this->applyMaturityFilter($baseQuery);
    //     $today = now()->startOfDay();
    //     $maturityCounts = [
    //         '7' => (clone $scopedQuery)->whereBetween('maturity_date', [$today->toDateString(), $today->copy()->addDays(7)->toDateString()])->count(),
    //         '15' => (clone $scopedQuery)->whereBetween('maturity_date', [$today->toDateString(), $today->copy()->addDays(15)->toDateString()])->count(),
    //         '30' => (clone $scopedQuery)->whereBetween('maturity_date', [$today->toDateString(), $today->copy()->addDays(30)->toDateString()])->count(),
    //     ];


    //     if (! $this->isAdmin) {
    //         $baseQuery->where('user_id', Auth::id());
    //     } elseif ($this->clientFilter !== 'all') {
    //         $baseQuery->where('user_id', (int) $this->clientFilter);
    //     }

    //     $allUserFds = (clone $baseQuery)->get();
    //     $institutions = $allUserFds->pluck('institution_name')->filter()->unique()->sort()->values();

    //     if ($this->categoryFilter !== 'all') {
    //         $baseQuery->where('category', $this->categoryFilter);
    //     }
    //     if ($this->institutionFilter !== 'all') {
    //         $baseQuery->where('institution_name', $this->institutionFilter);
    //     }

    //     match ($this->sortBy) {
    //         'principal_desc' => $baseQuery->orderByDesc('principal_amount'),
    //         'rate_desc' => $baseQuery->orderByDesc('interest_rate'),
    //         default => $baseQuery->orderBy('maturity_date'),
    //     };

    //     $deposits = $baseQuery->get();
    //     $summary = $calculator->summarizePortfolio($deposits);

    //     $rows = $deposits->map(function (FixedDeposit $fd) use ($calculator) {
    //         $eval = $calculator->evaluateDeposit($fd);
    //         return [
    //             'fd' => $fd,
    //             'principal' => $calculator->formatInr((float) $fd->principal_amount, true),
    //             'current_value' => $calculator->formatInr($eval['current_value'], true),
    //             'accrued_gain' => $calculator->formatInr($eval['accrued_gain'], true),
    //             'maturity_payout' => $calculator->formatInr((float) $fd->maturity_amount, true),
    //         ];
    //     });

    //     $clients = $this->isAdmin
    //         ? User::where('role', 'client')->orderBy('name')->get(['id', 'name', 'email'])
    //         : collect();

    //     return view('livewire.client.fd-manager', [
    //         'isAdmin' => $this->isAdmin,
    //         'clients' => $clients,
    //         'advisor' => AdvisorSetting::current(),
    //         'categories' => FdCategory::cases(),
    //         'payoutTypes' => PayoutType::cases(),
    //         'compoundingOptions' => CompoundingFrequency::cases(),
    //         'payoutFrequencies' => PayoutFrequency::cases(),
    //         'institutions' => $institutions,
    //         'rows' => $rows,
    //         'summaryFormatted' => [
    //             'fd_count' => $summary['fd_count'],
    //             'total_invested' => $calculator->formatInr($summary['total_invested'], true),
    //             'current_value' => $calculator->formatInr($summary['current_value'], true),
    //             'accrued_gain' => $calculator->formatInr($summary['accrued_gain'], true),
    //             'maturity_payout' => $calculator->formatInr($summary['maturity_payout'], true),
    //         ],
    //     ]);
    // }

    public function render(FdCalculationService $calculator)
    {
        $scopedQuery = FixedDeposit::query()->with('user:id,name,email');

        if (! $this->isAdmin) {
            $scopedQuery->where('user_id', Auth::id());
        } elseif ($this->clientFilter !== 'all') {
            $scopedQuery->where('user_id', (int) $this->clientFilter);
        }

        $today = now()->startOfDay();
        $maturityCounts = [
            '7' => (clone $scopedQuery)->whereBetween('maturity_date', [$today->toDateString(), $today->copy()->addDays(7)->toDateString()])->count(),
            '15' => (clone $scopedQuery)->whereBetween('maturity_date', [$today->toDateString(), $today->copy()->addDays(15)->toDateString()])->count(),
            '30' => (clone $scopedQuery)->whereBetween('maturity_date', [$today->toDateString(), $today->copy()->addDays(30)->toDateString()])->count(),
        ];

        $institutions = (clone $scopedQuery)->pluck('institution_name')->filter()->unique()->sort()->values();

        $baseQuery = (clone $scopedQuery);

        if ($this->categoryFilter !== 'all') {
            $baseQuery->where('category', $this->categoryFilter);
        }
        if ($this->institutionFilter !== 'all') {
            $baseQuery->where('institution_name', $this->institutionFilter);
        }

        $baseQuery = $this->applyMaturityFilter($baseQuery);

        match ($this->sortBy) {
            'principal_desc' => $baseQuery->orderByDesc('principal_amount'),
            'rate_desc' => $baseQuery->orderByDesc('interest_rate'),
            default => $baseQuery->orderBy('maturity_date'),
        };

        $deposits = $baseQuery->get();
        $summary = $calculator->summarizePortfolio($deposits);

        $rows = $deposits->map(function (FixedDeposit $fd) use ($calculator) {
            $eval = $calculator->evaluateDeposit($fd);
            return [
                'fd' => $fd,
                'principal' => $calculator->formatInr((float) $fd->principal_amount, true),
                'current_value' => $calculator->formatInr($eval['current_value'], true),
                'accrued_gain' => $calculator->formatInr($eval['accrued_gain'], true),
                'maturity_payout' => $calculator->formatInr((float) $fd->maturity_amount, true),
            ];
        });

        $clients = $this->isAdmin
            ? User::where('role', 'client')->orderBy('name')->get(['id', 'name', 'email'])
            : collect();

        return view('livewire.client.fd-manager', [
            'isAdmin' => $this->isAdmin,
            'clients' => $clients,
            'advisor' => AdvisorSetting::current(),
            'categories' => FdCategory::cases(),
            'payoutTypes' => PayoutType::cases(),
            'compoundingOptions' => CompoundingFrequency::cases(),
            'payoutFrequencies' => PayoutFrequency::cases(),
            'institutions' => $institutions,
            'maturityCounts' => $maturityCounts,
            'rows' => $rows,
            'summaryFormatted' => [
                'fd_count' => $summary['fd_count'],
                'total_invested' => $calculator->formatInr($summary['total_invested'], true),
                'current_value' => $calculator->formatInr($summary['current_value'], true),
                'accrued_gain' => $calculator->formatInr($summary['accrued_gain'], true),
                'maturity_payout' => $calculator->formatInr($summary['maturity_payout'], true),
            ],
        ]);
    }
}
