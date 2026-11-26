<?php

namespace App\Livewire\Admin;

use App\Enums\UserRole;
use App\Models\FixedDeposit;
use App\Models\User;
use App\Services\FdCalculationService;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Advisor Overview')]
class Dashboard extends Component
{
    public int $alertWindow = 30;

    public function setAlertWindow(int $days): void
    {
        if (in_array($days, [7, 15, 30], true)) {
            $this->alertWindow = $days;
        }
    }

    public function render(FdCalculationService $calculator): View
    {
        $allFds = FixedDeposit::query()->with('client')->orderBy('maturity_date')->get();
        $summary = $calculator->summarizePortfolio($allFds);

        $activeClientsCount = User::query()
            ->where('role', UserRole::Client->value)
            ->where('is_active', true)
            ->count();

        $alertCollection = match ($this->alertWindow) {
            7 => $summary['maturing_in_7_days'],
            15 => $summary['maturing_in_15_days'],
            default => $summary['maturing_in_30_days'],
        };

        $pipelineRows = $alertCollection->map(function (FixedDeposit $fd) use ($calculator): array {
            $eval = $calculator->evaluateDeposit($fd);

            return [
                'fd' => $fd,
                'days_left' => $eval['days_to_maturity'],
                'maturity_payout_formatted' => $calculator->formatInr($eval['maturity_payout'], true),
                'principal_formatted' => $calculator->formatInr((float) $fd->principal_amount, true),
                'whatsapp_url' => $this->buildClientWhatsappShareUrl($fd, $eval['days_to_maturity'], $eval['maturity_payout'], $calculator),
            ];
        });

        return view('livewire.admin.dashboard', [
            'kpis' => [
                'total_invested' => $calculator->formatInr($summary['total_invested'], true),
                'current_value' => $calculator->formatInr($summary['current_value'], true),
                'accrued_gain' => $calculator->formatInr($summary['accrued_gain'], true),
                'active_clients' => $activeClientsCount,
                'count_7' => $summary['maturing_in_7_days']->count(),
                'count_15' => $summary['maturing_in_15_days']->count(),
                'count_30' => $summary['maturing_in_30_days']->count(),
            ],
            'pipelineRows' => $pipelineRows,
        ]);
    }

    private function buildClientWhatsappShareUrl(FixedDeposit $fd, int $daysLeft, float $payout, FdCalculationService $calculator): ?string
    {
        $phone = preg_replace('/\D+/', '', (string) ($fd->client?->phone ?? ''));
        if (! $phone) {
            return null;
        }

        $text = sprintf(
            "Hello %s, your FD at %s (%s) matures on %s (in %d days). Maturity Payout: %s.",
            $fd->client->name,
            $fd->institution_name,
            $fd->account_number ?: 'A/C N/A',
            $fd->maturity_date->format('d M Y'),
            $daysLeft,
            $calculator->formatInr($payout, true)
        );

        return "https://wa.me/{$phone}?text=" . urlencode($text);
    }
}