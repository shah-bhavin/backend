<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CompoundingFrequency;
use App\Enums\PayoutType;
use App\Http\Controllers\Controller;
use App\Http\Resources\FixedDepositResource;
use App\Models\FixedDeposit;
use App\Models\User;
use App\Services\FdCalculationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class FixedDepositApiController extends Controller
{
    public function __construct(
        private readonly FdCalculationService $calculator
    ) {}

    public function clients(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $this->isAdminUser($user)) {
            return response()->json(['data' => []]);
        }

        $clients = User::query()
            ->where('role', 'client')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'phone']);

        return response()->json(['data' => $clients]);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $isAdmin = $this->isAdminUser($user);

        $query = FixedDeposit::query()->with('user:id,name,email');

        // Normal user sees only their own FDs; Admin sees ALL users' FDs
        if (! $isAdmin) {
            $query->where('user_id', $user->id);
        } elseif ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->input('user_id'));
        }

        $category = $request->query('category');
        if (is_string($category) && $category !== '' && $category !== 'all') {
            $query->where('category', $category);
        }

        $institution = $request->query('institution');
        if (is_string($institution) && $institution !== '' && $institution !== 'all') {
            $query->where('institution_name', $institution);
        }

        return FixedDepositResource::collection($query->orderBy('maturity_date')->get());
    }

    public function preview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'principal_amount' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'interest_rate' => ['required', 'numeric', 'min:0', 'max:99.99'],
            'start_date' => ['required', 'date'],
            'tenure_months' => ['required', 'integer', 'min:0', 'max:600'],
            'tenure_days' => ['required', 'integer', 'min:0', 'max:3650'],
            'payout_type' => ['required', 'in:cumulative,non_cumulative'],
            'compounding_frequency' => ['required', 'in:simple,monthly,quarterly'],
        ]);

        $schedule = $this->calculator->computeSchedule([
            ...$validated,
            'payout_type' => PayoutType::from($validated['payout_type']),
            'compounding_frequency' => CompoundingFrequency::from($validated['compounding_frequency']),
        ]);

        return response()->json([
            'data' => [
                'maturity_date' => $schedule['maturity_date']->toDateString(),
                'maturity_date_formatted' => $schedule['maturity_date']->format('d M Y'),
                'total_interest' => $schedule['total_interest'],
                'total_interest_formatted' => $this->calculator->formatInr($schedule['total_interest'], true),
                'maturity_amount' => $schedule['maturity_amount'],
                'maturity_amount_formatted' => $this->calculator->formatInr($schedule['maturity_amount'], true),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatePayload($request);
        $targetUserId = $request->user()->id;

        if ($this->isAdminUser($request->user()) && $request->filled('user_id')) {
            $targetUserId = (int) $request->input('user_id');
        }

        /** @var FixedDeposit $fd */
        $fd = FixedDeposit::query()->create([
            ...$validated,
            'user_id' => $targetUserId,
        ]);

        return (new FixedDepositResource($fd->fresh()->load('user:id,name,email')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, FixedDeposit $fd): FixedDepositResource
    {
        $this->authorizeOwner($request, $fd);

        return new FixedDepositResource($fd->load('user:id,name,email'));
    }

    public function update(Request $request, FixedDeposit $fd): FixedDepositResource
    {
        $this->authorizeOwner($request, $fd);
        $validated = $this->validatePayload($request);

        $updateData = $validated;
        if ($this->isAdminUser($request->user()) && $request->filled('user_id')) {
            $updateData['user_id'] = (int) $request->input('user_id');
        }

        $fd->update($updateData);

        return new FixedDepositResource($fd->fresh()->load('user:id,name,email'));
    }

    public function destroy(Request $request, FixedDeposit $fd): JsonResponse
    {
        $this->authorizeOwner($request, $fd);
        $fd->delete();

        return response()->json([
            'message' => 'Fixed Deposit deleted successfully.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request): array
    {
        $validated = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'institution_name' => ['required', 'string', 'max:160'],
            'scheme_name' => ['nullable', 'string', 'max:160'],
            'account_number' => ['nullable', 'string', 'max:100'],
            'category' => ['required', 'in:bank_fd,corporate_fd,post_office'],
            'payout_type' => ['required', 'in:cumulative,non_cumulative'],
            'compounding_frequency' => ['required', 'in:simple,monthly,quarterly'],
            'payout_frequency' => ['required', 'in:at_maturity,monthly,quarterly,half_yearly,yearly'],
            'principal_amount' => ['required', 'numeric', 'min:1', 'max:999999999999.99'],
            'interest_rate' => ['required', 'numeric', 'min:0', 'max:99.99'],
            'start_date' => ['required', 'date'],
            'tenure_months' => ['required', 'integer', 'min:0', 'max:600'],
            'tenure_days' => ['required', 'integer', 'min:0', 'max:3650'],
            'nominee_name' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ((int) $validated['tenure_months'] === 0 && (int) $validated['tenure_days'] === 0) {
            throw ValidationException::withMessages([
                'tenure_months' => ['Provide at least 1 month or 1 day of tenure.'],
            ]);
        }

        unset($validated['user_id']);

        return [
            ...$validated,
            'scheme_name' => $validated['scheme_name'] ?: null,
            'account_number' => $validated['account_number'] ?: null,
            'nominee_name' => $validated['nominee_name'] ?: null,
            'notes' => $validated['notes'] ?: null,
        ];
    }

    private function isAdminUser(mixed $user): bool
    {
        if (! $user) {
            return false;
        }

        if (method_exists($user, 'isAdmin') && $user->isAdmin()) {
            return true;
        }

        $role = is_object($user->role ?? null) ? $user->role->value : ($user->role ?? '');

        return in_array((string) $role, ['admin', 'advisor', 'super_admin'], true);
    }

    private function authorizeOwner(Request $request, FixedDeposit $fd): void
    {
        if ((int) $fd->user_id !== (int) $request->user()->id && ! $this->isAdminUser($request->user())) {
            abort(403, 'Unauthorized access to this Fixed Deposit.');
        }
    }
}