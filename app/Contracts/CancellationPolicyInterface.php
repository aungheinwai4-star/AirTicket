<?php

namespace App\Contracts;

use App\Models\CancellationPolicy;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use DateTimeInterface;

interface CancellationPolicyInterface extends BaseInterface
{
    public function applicable(
        int $airlineId,
        ?int $fareId,
        ?int $seatClassId,
        int $currencyId,
        ?DateTimeInterface $asOf = null
    ): ?CancellationPolicy;

    public function allWithRelations(): LengthAwarePaginator;

    public function findWithRelations(int $id): ?CancellationPolicy;

    public function optionData(): array;

    public function scopeMatches(int $airlineId, ?int $fareId, ?int $seatClassId, ?int $currencyId): bool;
}
