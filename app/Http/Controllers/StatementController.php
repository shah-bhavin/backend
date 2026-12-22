<?php

namespace App\Http\Controllers;

use App\Services\StatementPdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StatementController extends Controller
{
    public function __construct(
        private readonly StatementPdfService $statementPdfService
    ) {
    }

    public function pdf(Request $request)
    {
        $user = Auth::user();
        $filters = $this->extractFilters($request);
        $data = $this->statementPdfService->buildStatementData($user, $filters['category'], $filters);

        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('statements.fd-portfolio-pdf', $data);
            $filename = !empty($data['isAdminStatement'])
                ? 'all-users-fd-statement.pdf'
                : 'fd-statement-' . $user->id . '.pdf';

            return $pdf->download($filename);
        }

        return response()->view('statements.fd-portfolio-pdf', $data);
    }

    public function print(Request $request)
    {
        $user = Auth::user();
        $filters = $this->extractFilters($request);
        $data = $this->statementPdfService->buildStatementData($user, $filters['category'], $filters);

        return view('statements.fd-portfolio-print', $data);
    }

    private function extractFilters(Request $request): array
    {
        $maturity = (string) $request->query('maturity', 'all');
        $allowedMaturities = ['all', '7', '15', '30', 'custom'];
        if (! in_array($maturity, $allowedMaturities, true)) {
            $maturity = 'all';
        }

        $days = $request->integer('days');
        $customDays = ($maturity === 'custom' && $days > 0) ? min($days, 3650) : null;

        $institution = trim((string) $request->query('institution', ''));
        $clientId = $request->filled('client_id') ? $request->integer('client_id') : null;

        return [
            'category' => $request->query('category'),
            'institution' => $institution !== '' && $institution !== 'all' ? $institution : null,
            'maturity' => $maturity,
            'days' => $customDays,
            'client_id' => $clientId,
        ];
    }
}