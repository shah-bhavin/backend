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
        $category = $request->query('category');
        $data = $this->statementPdfService->buildStatementData($user, $category);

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
        $category = $request->query('category');
        $data = $this->statementPdfService->buildStatementData($user, $category);

        return view('statements.fd-portfolio-print', $data);
    }
}