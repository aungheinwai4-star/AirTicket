<?php

namespace App\Services;

use App\Contracts\CancellationPolicyInterface;
use App\Models\CancellationPolicy;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class CancellationPolicies
{
    public function __construct(private CancellationPolicyInterface $policies) {}

    public function all(): LengthAwarePaginator
    {
        return $this->policies->allWithRelations();
    }

    public function options(): array
    {
        return $this->policies->optionData();
    }

    public function find(int $id): ?CancellationPolicy
    {
        return $this->policies->findWithRelations($id);
    }

    public function create(array $data): CancellationPolicy
    {
        $this->validatePolicy($data);

        /** @var CancellationPolicy $policy */
        $policy = $this->policies->create($data);

        return $policy;
    }

    public function update(int $id, array $data): CancellationPolicy
    {
        $this->validatePolicy($data);
        $this->policies->update($id, $data);

        return $this->policies->findWithRelations($id)
            ?? throw new \LogicException('The updated cancellation policy could not be reloaded.');
    }

    private function validatePolicy(array $data): void
    {
        if (! $this->policies->scopeMatches(
            (int) $data['airline_id'],
            isset($data['fare_id']) ? (int) $data['fare_id'] : null,
            isset($data['seat_class_id']) ? (int) $data['seat_class_id'] : null,
            isset($data['currency_id']) ? (int) $data['currency_id'] : null
        )) {
            throw ValidationException::withMessages([
                'fare_id' => 'The selected fare, airline, seat class, or currency combination is invalid.',
            ]);
        }

        if (
            $data['fee_type'] === 'fixed'
            && (float) $data['fee_amount'] > 0
            && empty($data['currency_id'])
        ) {
            throw ValidationException::withMessages([
                'currency_id' => 'A currency is required for a fixed cancellation fee.',
            ]);
        }
    }
}
