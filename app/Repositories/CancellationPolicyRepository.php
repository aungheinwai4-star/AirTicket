<?php

namespace App\Repositories;

use App\Contracts\CancellationPolicyInterface;
use App\Models\CancellationPolicy;
use App\Models\Airline;
use App\Models\Fare;
use App\Models\MasterDataItem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use DateTimeInterface;

class CancellationPolicyRepository extends BaseRepository implements CancellationPolicyInterface
{
    public function __construct()
    {
        parent::__construct('CancellationPolicy');
    }

    public function applicable(
        int $airlineId,
        ?int $fareId,
        ?int $seatClassId,
        int $currencyId,
        ?DateTimeInterface $asOf = null
    ): ?CancellationPolicy {
        $asOf ??= now();
        $query = $this->query()
            ->where('airline_id', $airlineId)
            ->where('is_active', true)
            ->where(function (Builder $effective) use ($asOf): void {
                $effective->whereNull('effective_from')
                    ->orWhere('effective_from', '<=', $asOf);
            })
            ->where(function (Builder $effective) use ($asOf): void {
                $effective->whereNull('effective_until')
                    ->orWhere('effective_until', '>=', $asOf);
            })
            ->where(function (Builder $fare) use ($fareId): void {
                $fare->whereNull('fare_id');
                if ($fareId !== null) {
                    $fare->orWhere('fare_id', $fareId);
                }
            })
            ->where(function (Builder $seatClass) use ($seatClassId): void {
                $seatClass->whereNull('seat_class_id');
                if ($seatClassId !== null) {
                    $seatClass->orWhere('seat_class_id', $seatClassId);
                }
            })
            ->where(function (Builder $currency) use ($currencyId): void {
                $currency->whereNull('currency_id')
                    ->orWhere('currency_id', $currencyId);
            });

        if ($fareId !== null) {
            $query->orderByRaw('CASE WHEN fare_id = ? THEN 0 ELSE 1 END', [$fareId]);
        }

        if ($seatClassId !== null) {
            $query->orderByRaw('CASE WHEN seat_class_id = ? THEN 0 ELSE 1 END', [$seatClassId]);
        }

        $query->orderByRaw('CASE WHEN currency_id = ? THEN 0 ELSE 1 END', [$currencyId]);

        return $query->orderByDesc('effective_from')->first();
    }

    public function allWithRelations(): LengthAwarePaginator
    {
        return $this->query()
            ->with(['airline:id,name', 'fare:id,flight_id,seat_class_id', 'seatClass', 'currency'])
            ->orderBy('airline_id')
            ->orderByDesc('effective_from')
            ->paginate(15)
            ->withQueryString();
    }

    public function findWithRelations(int $id): ?CancellationPolicy
    {
        /** @var CancellationPolicy|null $policy */
        return $this->query()
            ->with(['airline', 'fare', 'seatClass', 'currency'])
            ->find($id);
    }

    public function optionData(): array
    {
        return [
            'airlines' => Airline::query()->orderBy('name')->get(['id', 'name']),
            'fares' => Fare::query()
                ->with(['flight:id,airline_id,flight_number', 'seatClass:id,value,label'])
                ->orderBy('flight_id')
                ->get(['id', 'flight_id', 'seat_class_id', 'currency_id', 'total_fare']),
            'seatClasses' => MasterDataItem::query()
                ->where('is_active', true)
                ->whereHas('category', fn ($query) => $query->where('key', 'seat-class'))
                ->orderBy('sort_order')
                ->get(['id', 'key', 'value', 'label']),
            'currencies' => MasterDataItem::query()
                ->where('is_active', true)
                ->whereHas('category', fn ($query) => $query->where('key', 'currency'))
                ->orderBy('sort_order')
                ->get(['id', 'key', 'value', 'label']),
        ];
    }

    public function scopeMatches(
        int $airlineId,
        ?int $fareId,
        ?int $seatClassId,
        ?int $currencyId
    ): bool {
        if ($fareId !== null) {
            $fareQuery = Fare::query()
                ->whereKey($fareId)
                ->whereHas('flight', fn ($query) => $query->where('airline_id', $airlineId));
            if ($seatClassId !== null) {
                $fareQuery->where('seat_class_id', $seatClassId);
            }
            $fareMatches = $fareQuery->exists();
            if (! $fareMatches) {
                return false;
            }
        }

        if ($seatClassId !== null && ! MasterDataItem::query()
            ->whereKey($seatClassId)
            ->where('is_active', true)
            ->whereHas('category', fn ($query) => $query->where('key', 'seat-class'))
            ->exists()) {
            return false;
        }

        return $currencyId === null || MasterDataItem::query()
            ->whereKey($currencyId)
            ->where('is_active', true)
            ->whereHas('category', fn ($query) => $query->where('key', 'currency'))
            ->exists();
    }
}
