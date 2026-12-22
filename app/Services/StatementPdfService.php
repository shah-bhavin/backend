<?php

namespace App\Services;

use App\Models\AdvisorSetting;
use App\Models\FixedDeposit;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class StatementPdfService
{
    public function __construct(
        private readonly FdCalculationService $calculator
    ) {}

    /**
     * Build common statement view data for both PDF download and Print view.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildStatementData(User $client, ?string $categoryFilter = null, array $filters = []): array
    {
        $today = now()->startOfDay();

        $maturity = (string) ($filters['maturity'] ?? 'all');
        $days = isset($filters['days']) && (int) $filters['days'] > 0 ? (int) $filters['days'] : null;
        $institution = !empty($filters['institution']) ? (string) $filters['institution'] : null;
        $clientId = !empty($filters['client_id']) ? (int) $filters['client_id'] : null;

        $roleValue = $client->role instanceof \BackedEnum
            ? (string) $client->role->value
            : strtolower((string) ($client->role ?? 'client'));

        $isAdmin = in_array($roleValue, ['admin', 'advisor', 'super_admin'], true);

        $query = FixedDeposit::query()
            ->with('user:id,name,email')
            ->orderBy('maturity_date');

        // Normal user sees only own FDs; Admin can filter by client_id or view all
        if (!$isAdmin) {
            $query->where('user_id', $client->id);
        } elseif ($clientId) {
            $query->where('user_id', $clientId);
        }

        if ($categoryFilter && $categoryFilter !== 'all') {
            $query->where('category', $categoryFilter);
        }

        // Institution & maturity filters apply to BOTH user and admin
        if ($institution && $institution !== 'all') {
            $query->where('institution_name', $institution);
        }

        match ($maturity) {
            '7' => $query->whereBetween('maturity_date', [$today->toDateString(), $today->copy()->addDays(7)->toDateString()]),
            '15' => $query->whereBetween('maturity_date', [$today->toDateString(), $today->copy()->addDays(15)->toDateString()]),
            '30' => $query->whereBetween('maturity_date', [$today->toDateString(), $today->copy()->addDays(30)->toDateString()]),
            'custom' => $days
                ? $query->whereBetween('maturity_date', [$today->toDateString(), $today->copy()->addDays($days)->toDateString()])
                : null,
            default => null,
        };

        $deposits = $query->get();
        $filteredClientName = null;
        if ($isAdmin && $clientId) {
            $filteredClientName = User::query()->whereKey($clientId)->value('name') ?? "Client #{$clientId}";
        } elseif (!$isAdmin) {
            $filteredClientName = $client->name;
        }

        $categoryLabel = ($categoryFilter && $categoryFilter !== 'all')
            ? (method_exists(\App\Enums\FdCategory::class, 'tryFrom')
                ? (\App\Enums\FdCategory::tryFrom($categoryFilter)?->label() ?? $categoryFilter)
                : $categoryFilter)
            : 'All Categories';

        $maturityLabel = match ($maturity) {
            '7' => 'Expiring within 7 days',
            '15' => 'Expiring within 15 days',
            '30' => 'Expiring within 30 days',
            'custom' => $days ? "Expiring within {$days} days" : 'All Maturities',
            default => 'All Maturities',
        };

        $institutionLabel = ($institution && $institution !== 'all') ? $institution : 'All Banks / Institutions';

        $filterParts = [];
        if ($filteredClientName) {
            $filterParts[] = "Client: {$filteredClientName}";
        } elseif ($isAdmin) {
            $filterParts[] = 'Scope: All Clients';
        }
        if ($categoryFilter && $categoryFilter !== 'all') {
            $filterParts[] = "Category: {$categoryLabel}";
        }
        if ($institution && $institution !== 'all') {
            $filterParts[] = "Bank: {$institutionLabel}";
        }
        if ($maturity !== 'all' && !($maturity === 'custom' && !$days)) {
            $filterParts[] = $maturityLabel;
        }

        $hasActiveFilters = count($filterParts) > ($isAdmin ? 1 : 1)
            || ($categoryFilter && $categoryFilter !== 'all')
            || ($institution && $institution !== 'all')
            || ($maturity !== 'all' && !($maturity === 'custom' && !$days));

        // $filterBannerText = !empty($filterParts)
        //     ? 'Filtered Statement — Showing only FDs matching: ' . implode(' • ', $filterParts) . '.'
        //     : 'Complete Portfolio Statement — Showing all Fixed Deposits.';
        $filterBannerText = !empty($filterParts)
            ? 'Filtered Statement'
            : 'Complete Portfolio Statement — Showing all Fixed Deposits.';


        $summary = $this->calculator->summarizePortfolio($deposits);
        $advisor = AdvisorSetting::current();

        $logoFilePath = null;
        if ($advisor->logo_path && Storage::disk('public')->exists($advisor->logo_path)) {
            $logoFilePath = Storage::disk('public')->path($advisor->logo_path);
        }

        $items = $deposits->map(function (FixedDeposit $fd): array {
            $eval = $this->calculator->evaluateDeposit($fd);

            return [
                'fd' => $fd,
                'client_name' => $fd->user?->name,
                'client_email' => $fd->user?->email,
                'principal_fmt' => $this->calculator->formatInr((float) $fd->principal_amount, true),
                'current_value_fmt' => $this->calculator->formatInr($eval['current_value'], true),
                'accrued_gain_fmt' => $this->calculator->formatInr($eval['accrued_gain'], true),
                'maturity_payout_fmt' => $this->calculator->formatInr($eval['maturity_payout'], true),
                'days_to_maturity' => $eval['days_to_maturity'],
                'is_matured' => $eval['is_matured'],
            ];
        });

        return [
            'client' => $client,
            'isAdminStatement' => $isAdmin,
            'advisor' => $advisor,
            'logoFilePath' => $logoFilePath,
            'generatedAt' => now(),
            'categoryFilter' => $categoryFilter ?: 'all',
            'institutionFilter' => $institution ?: 'all',
            'maturityFilter' => $maturity,
            'customMaturityDays' => $days,
            'activeFilters' => [
                'category' => $categoryFilter ?: 'all',
                'institution' => $institution ?: 'all',
                'maturity' => $maturity,
                'days' => $days,
                'client_id' => $isAdmin ? $clientId : $client->id,
            ],
            'items' => $items,
            'summaryFormatted' => [
                'total_invested' => $this->calculator->formatInr($summary['total_invested'], true),
                'current_value' => $this->calculator->formatInr($summary['current_value'], true),
                'accrued_gain' => $this->calculator->formatInr($summary['accrued_gain'], true),
                'maturity_payout' => $this->calculator->formatInr($summary['maturity_payout'], true),
                'fd_count' => $summary['fd_count'],
            ],
            'hasActiveFilters' => $hasActiveFilters,
            'filterBannerText' => $filterBannerText,
            'filterMeta' => [
                'client' => $filteredClientName ?? ($isAdmin ? 'All Clients' : $client->name),
                'category' => $categoryLabel,
                'bank' => $institutionLabel,
                'maturity' => $maturityLabel,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function downloadPdf(User $client, ?string $categoryFilter = null, array $filters = []): Response
    {
        $data = $this->buildStatementData($client, $categoryFilter, $filters);

        $pdf = Pdf::loadView('statements.fd-portfolio-pdf', $data)
            ->setPaper('a4', 'portrait');

        $safeSlug = str($client->name)->slug()->toString() ?: 'client';
        $fileName = "fd-statement-{$safeSlug}-" . now()->format('Y-m-d') . '.pdf';

        return $pdf->download($fileName);
    }
}
