<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\StatementPdfService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class StatementController extends Controller
{
    public function __construct(
        private readonly StatementPdfService $statementPdfService
    ) {
    }

    public function clientPdf(Request $request): Response
    {
        $category = $request->query('category');
        $categoryValue = is_string($category) ? $category : null;

        return $this->statementPdfService->downloadPdf($request->user(), $categoryValue);
    }

    public function clientPrint(Request $request): View
    {
        $category = $request->query('category');
        $categoryValue = is_string($category) ? $category : null;

        $data = $this->statementPdfService->buildStatementData($request->user(), $categoryValue);
        $data['isPrintView'] = true;

        return view('statements.fd-portfolio-print', $data);
    }

    public function adminClientPdf(Request $request, User $client): Response
    {
        abort_unless($client->role === UserRole::Client, 404);

        $category = $request->query('category');
        $categoryValue = is_string($category) ? $category : null;

        return $this->statementPdfService->downloadPdf($client, $categoryValue);
    }
}