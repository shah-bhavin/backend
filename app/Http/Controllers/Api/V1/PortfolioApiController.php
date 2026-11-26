<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AdvisorSetting;
use App\Services\FdCalculationService;
use App\Services\StatementPdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PortfolioApiController extends Controller
{
    public function __construct(
        private readonly FdCalculationService $calculator,
        private readonly StatementPdfService $statementPdfService
    ) {
    }

    public function summary(Request $request): JsonResponse
    {
        $fds = $request->user()->fixedDeposits()->orderBy('maturity_date')->get();
        $summary = $this->calculator->summarizePortfolio($fds);

        $upcoming30Days = $summary['maturing_in_30_days']->values()->map(function ($fd) {
            $eval = $this->calculator->evaluateDeposit($fd);

            return [
                'id' => $fd->id,
                'institution_name' => $fd->institution_name,
                'scheme_name' => $fd->scheme_name,
                'maturity_date' => $fd->maturity_date->toDateString(),
                'days_to_maturity' => $eval['days_to_maturity'],
                'maturity_payout' => $eval['maturity_payout'],
                'maturity_payout_formatted' => $this->calculator->formatInr($eval['maturity_payout'], true),
            ];
        });

        return response()->json([
            'data' => [
                'fd_count' => $summary['fd_count'],
                'total_invested' => $summary['total_invested'],
                'total_invested_formatted' => $this->calculator->formatInr($summary['total_invested'], true),
                'current_value' => $summary['current_value'],
                'current_value_formatted' => $this->calculator->formatInr($summary['current_value'], true),
                'accrued_gain' => $summary['accrued_gain'],
                'accrued_gain_formatted' => $this->calculator->formatInr($summary['accrued_gain'], true),
                'maturity_payout' => $summary['maturity_payout'],
                'maturity_payout_formatted' => $this->calculator->formatInr($summary['maturity_payout'], true),
                'maturing_in_30_days' => $upcoming30Days,
            ],
        ]);
    }

    public function advisor(): JsonResponse
    {
        $advisor = AdvisorSetting::current();

        return response()->json([
            'data' => [
                'firm_name' => $advisor->firm_name,
                'advisor_name' => $advisor->advisor_name,
                'logo_url' => $advisor->logo_url,
                'phone' => $advisor->phone,
                'whatsapp_number' => $advisor->whatsapp_number,
                'whatsapp_link' => $advisor->whatsapp_link,
                'email' => $advisor->email,
                'address' => $advisor->address,
                'disclaimer' => $advisor->disclaimer,
            ],
        ]);
    }

    public function downloadStatementPdf(Request $request): Response
    {
        $category = $request->query('category');
        $categoryValue = is_string($category) ? $category : null;

        return $this->statementPdfService->downloadPdf($request->user(), $categoryValue);
    }
}