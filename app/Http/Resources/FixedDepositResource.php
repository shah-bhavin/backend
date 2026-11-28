<?php

namespace App\Http\Resources;

use App\Services\FdCalculationService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FixedDepositResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var FdCalculationService $calculator */
        $calculator = app(FdCalculationService::class);
        $eval = $calculator->evaluateDeposit($this->resource);
        $principal = (float) $this->principal_amount;
        $owner = $this->relationLoaded('user') ? $this->user : null;

        return [
            'id' => $this->id,
            'user_id' => (int) $this->user_id,
            'client_name' => $owner?->name,
            'client_email' => $owner?->email,
            'institution_name' => $this->institution_name,
            'scheme_name' => $this->scheme_name,
            'account_number' => $this->account_number,
            'category' => $this->category->value,
            'category_label' => $this->category->label(),
            'payout_type' => $this->payout_type->value,
            'payout_type_label' => $this->payout_type->label(),
            'compounding_frequency' => $this->compounding_frequency->value,
            'compounding_frequency_label' => $this->compounding_frequency->label(),
            'payout_frequency' => $this->payout_frequency->value,
            'payout_frequency_label' => $this->payout_frequency->label(),
            'principal_amount' => round($principal, 2),
            'principal_formatted' => $calculator->formatInr($principal, true),
            'interest_rate' => (float) $this->interest_rate,
            'start_date' => $this->start_date->toDateString(),
            'tenure_months' => (int) $this->tenure_months,
            'tenure_days' => (int) $this->tenure_days,
            'maturity_date' => $this->maturity_date->toDateString(),
            'maturity_amount' => $eval['maturity_payout'],
            'maturity_amount_formatted' => $calculator->formatInr($eval['maturity_payout'], true),
            'current_value' => $eval['current_value'],
            'current_value_formatted' => $calculator->formatInr($eval['current_value'], true),
            'accrued_gain' => $eval['accrued_gain'],
            'accrued_gain_formatted' => $calculator->formatInr($eval['accrued_gain'], true),
            'days_to_maturity' => $eval['days_to_maturity'],
            'is_matured' => $eval['is_matured'],
            'nominee_name' => $this->nominee_name,
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}