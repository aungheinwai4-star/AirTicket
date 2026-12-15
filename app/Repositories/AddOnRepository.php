<?php

namespace App\Repositories;

use App\Contracts\AddOnInterface;
use App\Models\AddOnHistory;
use App\Models\AddOnPriceRule;
use App\Models\AddOnRule;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class AddOnRepository extends BaseRepository implements AddOnInterface
{
    public function __construct()
    {
        parent::__construct('AddOn');
    }

    public function getPriceRules(): Collection
    {
        return AddOnPriceRule::query()->with(['addOn:id,name', 'airline:id,name', 'status:id,value,label'])
            ->latest('effective_from')->get();
    }

    public function findPriceRule(int $id): AddOnPriceRule
    {
        return AddOnPriceRule::query()->with('addOn:id,name')->findOrFail($id);
    }

    public function createPriceRule(array $data): AddOnPriceRule
    {
        return AddOnPriceRule::query()->create($data);
    }

    public function deletePriceRule(int $id): bool
    {
        return (bool) $this->findPriceRule($id)->delete();
    }

    public function getAvailabilityRule(int $addOnId): ?AddOnRule
    {
        return AddOnRule::query()->with('cabins:id,value,label')->where('add_on_id', $addOnId)->first();
    }

    public function saveAvailabilityRule(int $addOnId, array $data, array $seatClassIds): AddOnRule
    {
        return DB::transaction(function () use ($addOnId, $data, $seatClassIds): AddOnRule {
            $rule = AddOnRule::query()->updateOrCreate(['add_on_id' => $addOnId], $data);
            $rule->cabins()->sync($seatClassIds);
            return $rule->load('cabins:id,value,label');
        });
    }

    public function getHistory(): Collection
    {
        return AddOnHistory::query()->with('user:id,first_name,middle_name,last_name')->latest()->limit(100)->get();
    }

    public function recordHistory(array $data): AddOnHistory
    {
        return AddOnHistory::query()->create($data);
    }
}
