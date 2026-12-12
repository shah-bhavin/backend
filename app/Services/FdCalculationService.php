<?php

namespace App\Services;

use App\Enums\CompoundingFrequency;
use App\Enums\PayoutType;
use App\Models\FixedDeposit;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class FdCalculationService
{
    private const DAYS_IN_YEAR = 365.0;

    /**
     * Calculate maturity date and maturity payout from raw FD parameters.
     *
     * @param  array<string, mixed>  $attributes
     * @return array{maturity_date: Carbon, maturity_amount: float, total_interest: float, tenure_years: float}
     */
    public function computeSchedule(array $attributes): array
    {
        $startDate = $this->parseDate($attributes['start_date']);
        $tenureMonths = max(0, (int) ($attributes['tenure_months'] ?? 0));
        $tenureDays = max(0, (int) ($attributes['tenure_days'] ?? 0));
        $principal = max(0.0, (float) ($attributes['principal_amount'] ?? 0.0));
        $annualRate = max(0.0, (float) ($attributes['interest_rate'] ?? 0.0));

        $payoutType = $attributes['payout_type'] instanceof PayoutType
            ? $attributes['payout_type']
            : PayoutType::from((string) ($attributes['payout_type'] ?? PayoutType::Cumulative->value));

        $compounding = $attributes['compounding_frequency'] instanceof CompoundingFrequency
            ? $attributes['compounding_frequency']
            : CompoundingFrequency::from((string) ($attributes['compounding_frequency'] ?? CompoundingFrequency::Quarterly->value));

        $maturityDate = $startDate->copy()
            ->addMonthsNoOverflow($tenureMonths)
            ->addDays($tenureDays);

        $totalDays = max(0, $startDate->diffInDays($maturityDate, false));
        $years = $totalDays / self::DAYS_IN_YEAR;

        $totalInterest = $this->calculateInterestForPeriod(
            principal: $principal,
            annualRatePercent: $annualRate,
            years: $years,
            compounding: $compounding,
            payoutType: $payoutType,
        );

        $maturityAmount = $payoutType === PayoutType::Cumulative
            ? round($principal + $totalInterest, 2)
            : round($principal, 2);

        return [
            'maturity_date' => $maturityDate,
            'maturity_amount' => $maturityAmount,
            'total_interest' => round($totalInterest, 2),
            'tenure_years' => round($years, 6),
        ];
    }

    /**
     * Derive months and days between start_date and maturity_date.
     *
     * @return array{tenure_months: int, tenure_days: int}
     */
    public function computeTenureFromDates(string|CarbonInterface $startDate, string|CarbonInterface $maturityDate): array
    {
        $start = $this->parseDate($startDate);
        $maturity = $this->parseDate($maturityDate);

        if ($maturity->lessThanOrEqualTo($start)) {
            return ['tenure_months' => 0, 'tenure_days' => 1];
        }

        $months = (int) $start->diffInMonths($maturity, false);
        $afterMonths = $start->copy()->addMonthsNoOverflow($months);
        $days = max(0, (int) $afterMonths->diffInDays($maturity, false));

        if ($months === 0 && $days === 0) {
            $days = 1;
        }

        return [
            'tenure_months' => $months,
            'tenure_days' => $days,
        ];
    }

    /**
     * Compute current accrued value and gain for a persisted FixedDeposit as of a reference date.
     *
     * @return array{current_value: float, accrued_gain: float, maturity_payout: float, days_to_maturity: int, is_matured: bool}
     */
    public function evaluateDeposit(FixedDeposit $fd, ?CarbonInterface $asOfDate = null): array
    {
        $asOf = ($asOfDate ? Carbon::instance($asOfDate) : Carbon::today())->startOfDay();
        $start = $fd->start_date->copy()->startOfDay();
        $maturity = $fd->maturity_date->copy()->startOfDay();
        $principal = (float) $fd->principal_amount;
        $rate = (float) $fd->interest_rate;

        $payoutType = $fd->payout_type instanceof PayoutType
            ? $fd->payout_type
            : PayoutType::from((string) $fd->payout_type);

        $compounding = $fd->compounding_frequency instanceof CompoundingFrequency
            ? $fd->compounding_frequency
            : CompoundingFrequency::from((string) $fd->compounding_frequency);

        $daysToMaturity = (int) $asOf->diffInDays($maturity, false);
        $isMatured = $asOf->greaterThanOrEqualTo($maturity);

        if ($asOf->lessThanOrEqualTo($start)) {
            $accruedInterest = 0.0;
        } elseif ($isMatured) {
            $totalDays = max(0, $start->diffInDays($maturity, false));
            $accruedInterest = $this->calculateInterestForPeriod(
                principal: $principal,
                annualRatePercent: $rate,
                years: $totalDays / self::DAYS_IN_YEAR,
                compounding: $compounding,
                payoutType: $payoutType,
            );
        } else {
            $elapsedDays = max(0, $start->diffInDays($asOf, false));
            $accruedInterest = $this->calculateInterestForPeriod(
                principal: $principal,
                annualRatePercent: $rate,
                years: $elapsedDays / self::DAYS_IN_YEAR,
                compounding: $compounding,
                payoutType: $payoutType,
            );
        }

        $currentValue = $payoutType === PayoutType::Cumulative
            ? round($principal + $accruedInterest, 2)
            : round($principal, 2);

        $accruedGain = round($accruedInterest, 2);

        return [
            'current_value' => $currentValue,
            'accrued_gain' => $accruedGain,
            'maturity_payout' => round((float) $fd->maturity_amount, 2),
            'days_to_maturity' => $daysToMaturity,
            'is_matured' => $isMatured,
        ];
    }

    /**
     * Summarize a collection of FixedDeposit records for a client or firm-wide portfolio.
     *
     * @param  Collection<int, FixedDeposit>  $deposits
     * @return array<string, mixed>
     */
    public function summarizePortfolio(Collection $deposits, ?CarbonInterface $asOfDate = null): array
    {
        $totalInvested = 0.0;
        $currentValue = 0.0;
        $accruedGain = 0.0;
        $maturityPayout = 0.0;

        $maturing7Days = collect();
        $maturing15Days = collect();
        $maturing30Days = collect();

        foreach ($deposits as $fd) {
            $eval = $this->evaluateDeposit($fd, $asOfDate);

            $totalInvested += (float) $fd->principal_amount;
            $currentValue += $eval['current_value'];
            $accruedGain += $eval['accrued_gain'];
            $maturityPayout += $eval['maturity_payout'];

            $days = $eval['days_to_maturity'];
            if ($days >= 0 && $days <= 7) {
                $maturing7Days->push($fd);
            }
            if ($days >= 0 && $days <= 15) {
                $maturing15Days->push($fd);
            }
            if ($days >= 0 && $days <= 30) {
                $maturing30Days->push($fd);
            }
        }

        return [
            'total_invested' => round($totalInvested, 2),
            'current_value' => round($currentValue, 2),
            'accrued_gain' => round($accruedGain, 2),
            'maturity_payout' => round($maturityPayout, 2),
            'fd_count' => $deposits->count(),
            'maturing_in_7_days' => $maturing7Days,
            'maturing_in_15_days' => $maturing15Days,
            'maturing_in_30_days' => $maturing30Days,
        ];
    }

    /**
     * Format a numeric amount in Indian Rupee notation (e.g. ₹8,50,000 or ₹8,50,000.50).
     */
    public function formatInr(float $amount, bool $withDecimals = false): string
    {
        $negative = $amount < 0;
        $absAmount = abs($amount);

        if ($withDecimals) {
            [$intPart, $decPart] = explode('.', number_format($absAmount, 2, '.', ''));
        } else {
            $intPart = (string) round($absAmount);
            $decPart = null;
        }

        $formattedInt = $this->formatIndianGrouping($intPart);
        $result = '₹' . $formattedInt . ($decPart !== null ? '.' . $decPart : '');

        return $negative ? '-' . $result : $result;
    }

    private function calculateInterestForPeriod(
        float $principal,
        float $annualRatePercent,
        float $years,
        CompoundingFrequency $compounding,
        PayoutType $payoutType
        ): float {
            if ($principal <= 0.0 || $annualRatePercent <= 0.0 || $years <= 0.0) {
                return 0.0;
            }

            $rate = $annualRatePercent / 100.0;

            if ($compounding === CompoundingFrequency::Simple || $payoutType === PayoutType::NonCumulative) {
                return $principal * $rate * $years;
            }

            $n = $compounding->periodsPerYear();
            $totalPeriods = $n * $years;
            $amount = $principal * pow(1.0 + ($rate / $n), $totalPeriods);

            return max(0.0, $amount - $principal);
    }

    private function formatIndianGrouping(string $digits): string
    {
        $len = strlen($digits);
        if ($len <= 3) {
            return $digits;
        }

        $lastThree = substr($digits, -3);
        $remaining = substr($digits, 0, -3);
        $groupedRemaining = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $remaining);

        return $groupedRemaining . ',' . $lastThree;
    }

    private function parseDate(mixed $date): Carbon
    {
        if ($date instanceof CarbonInterface) {
            return Carbon::instance($date)->startOfDay();
        }

        return Carbon::parse((string) $date)->startOfDay();
    }
}
