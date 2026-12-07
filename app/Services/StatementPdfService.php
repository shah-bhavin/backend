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
    ) {
    }

    /**
     * Build common statement view data for both PDF download and Print view.
     *
     * @return array<string, mixed>
     */
    // public function buildStatementData(User $client, ?string $categoryFilter = null): array
    // {
    //     $query = FixedDeposit::query()
    //         ->where('user_id', $client->id)
    //         ->orderBy('maturity_date');

    //     if ($categoryFilter && $categoryFilter !== 'all') {
    //         $query->where('category', $categoryFilter);
    //     }

    //     $deposits = $query->get();
    //     $summary = $this->calculator->summarizePortfolio($deposits);
    //     $advisor = AdvisorSetting::current();

    //     $logoFilePath = null;
    //     if ($advisor->logo_path && Storage::disk('public')->exists($advisor->logo_path)) {
    //         $logoFilePath = Storage::disk('public')->path($advisor->logo_path);
    //     }

    //     $items = $deposits->map(function (FixedDeposit $fd): array {
    //         $eval = $this->calculator->evaluateDeposit($fd);

    //         return [
    //             'fd' => $fd,
    //             'principal_fmt' => $this->calculator->formatInr((float) $fd->principal_amount, true),
    //             'current_value_fmt' => $this->calculator->formatInr($eval['current_value'], true),
    //             'accrued_gain_fmt' => $this->calculator->formatInr($eval['accrued_gain'], true),
    //             'maturity_payout_fmt' => $this->calculator->formatInr($eval['maturity_payout'], true),
    //             'days_to_maturity' => $eval['days_to_maturity'],
    //             'is_matured' => $eval['is_matured'],
    //         ];
    //     });

    //     return [
    //         'client' => $client,
    //         'advisor' => $advisor,
    //         'logoFilePath' => $logoFilePath,
    //         'generatedAt' => now(),
    //         'categoryFilter' => $categoryFilter ?: 'all',
    //         'items' => $items,
    //         'summaryFormatted' => [
    //             'total_invested' => $this->calculator->formatInr($summary['total_invested'], true),
    //             'current_value' => $this->calculator->formatInr($summary['current_value'], true),
    //             'accrued_gain' => $this->calculator->formatInr($summary['accrued_gain'], true),
    //             'maturity_payout' => $this->calculator->formatInr($summary['maturity_payout'], true),
    //             'fd_count' => $summary['fd_count'],
    //         ],
    //     ];
    // }

    public function buildStatementData(User $client, ?string $categoryFilter = null): array
    {
        $roleValue = $client->role instanceof \BackedEnum
            ? (string) $client->role->value
            : strtolower((string) ($client->role ?? 'client'));

        $isAdmin = in_array($roleValue, ['admin', 'advisor', 'super_admin'], true);

        $query = FixedDeposit::query()
            ->with('user:id,name,email')
            ->orderBy('maturity_date');

        // Normal client sees only their own FDs; Admin gets ALL users' FDs
        if (!$isAdmin) {
            $query->where('user_id', $client->id);
        }

        if ($categoryFilter && $categoryFilter !== 'all') {
            $query->where('category', $categoryFilter);
        }

        $deposits = $query->get();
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
            'items' => $items,
            'summaryFormatted' => [
                'total_invested' => $this->calculator->formatInr($summary['total_invested'], true),
                'current_value' => $this->calculator->formatInr($summary['current_value'], true),
                'accrued_gain' => $this->calculator->formatInr($summary['accrued_gain'], true),
                'maturity_payout' => $this->calculator->formatInr($summary['maturity_payout'], true),
                'fd_count' => $summary['fd_count'],
            ],
        ];
    }


    public function downloadPdf(User $client, ?string $categoryFilter = null): Response
    {
        $data = $this->buildStatementData($client, $categoryFilter);

        $pdf = Pdf::loadView('statements.fd-portfolio-pdf', $data)
            ->setPaper('a4', 'portrait');

        $safeSlug = str($client->name)->slug()->toString() ?: 'client';
        $fileName = "fd-statement-{$safeSlug}-" . now()->format('Y-m-d') . '.pdf';

        return $pdf->download($fileName);
    }
}