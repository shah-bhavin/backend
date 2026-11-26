<?php

namespace App\Livewire\Client;

use App\Models\AdvisorSetting;
use App\Services\FdCalculationService;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Portfolio Dashboard')]
class Dashboard extends Component
{
    public function render(FdCalculationService $calculator): View
    {
        $fds = auth()->user()->fixedDeposits()->orderBy('maturity_date')->get();
        $summary = $calculator->summarizePortfolio($fds);
        $advisor = AdvisorSetting::current();

        $upcoming = $fds->filter(function ($fd) use ($calculator) {
            $days = $calculator->evaluateDeposit($fd)['days_to_maturity'];
            return $days >= 0 && $days <= 30;
        })->take(5);

        return view('livewire.client.dashboard', [
            'cards' => [
                'total_invested' => $calculator->formatInr($summary['total_invested'], true),
                'current_value' => $calculator->formatInr($summary['current_value'], true),
                'accrued_gain' => $calculator->formatInr($summary['accrued_gain'], true),
                'maturity_payout' => $calculator->formatInr($summary['maturity_payout'], true),
            ],
            'upcomingFds' => $upcoming,
            'advisor' => $advisor,
            'calculator' => $calculator,
        ]);
    }
}