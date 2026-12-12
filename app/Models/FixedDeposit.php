<?php

namespace App\Models;

use App\Enums\CompoundingFrequency;
use App\Enums\FdCategory;
use App\Enums\PayoutFrequency;
use App\Enums\PayoutType;
use App\Services\FdCalculationService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FixedDeposit extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'institution_name',
        'scheme_name',
        'account_number',
        'category',
        'payout_type',
        'compounding_frequency',
        'payout_frequency',
        'principal_amount',
        'interest_rate',
        'start_date',
        'tenure_months',
        'tenure_days',
        'maturity_date',
        'maturity_amount',
        'nominee_name',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'category' => FdCategory::class,
            'payout_type' => PayoutType::class,
            'compounding_frequency' => CompoundingFrequency::class,
            'payout_frequency' => PayoutFrequency::class,
            'principal_amount' => 'decimal:2',
            'interest_rate' => 'decimal:2',
            'start_date' => 'date',
            'tenure_months' => 'integer',
            'tenure_days' => 'integer',
            'maturity_date' => 'date',
            'maturity_amount' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (FixedDeposit $fd): void {
            $calculator = app(FdCalculationService::class);
            $computed = $calculator->computeSchedule([
                'principal_amount' => (float) $fd->principal_amount,
                'interest_rate' => (float) $fd->interest_rate,
                'start_date' => $fd->start_date,
                'tenure_months' => (int) ($fd->tenure_months ?? 0),
                'tenure_days' => (int) ($fd->tenure_days ?? 0),
                'payout_type' => $fd->payout_type instanceof PayoutType
                    ? $fd->payout_type
                    : PayoutType::from((string) $fd->payout_type),
                'compounding_frequency' => $fd->compounding_frequency instanceof CompoundingFrequency
                    ? $fd->compounding_frequency
                    : CompoundingFrequency::from((string) $fd->compounding_frequency),
            ]);

            $fd->maturity_date = $computed['maturity_date'];
            if ($fd->maturity_amount === null || $fd->maturity_amount === '') {
                $fd->maturity_amount = $computed['maturity_amount'];
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
