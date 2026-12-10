<?php

namespace App\Contracts;

use App\Models\AddOnHistory;
use App\Models\AddOnPriceRule;
use App\Models\AddOnRule;
use Illuminate\Database\Eloquent\Collection;

interface AddOnInterface extends BaseInterface
{
    public function getPriceRules(): Collection;
    public function findPriceRule(int $id): AddOnPriceRule;
    public function createPriceRule(array $data): AddOnPriceRule;
    public function deletePriceRule(int $id): bool;
    public function getAvailabilityRule(int $addOnId): ?AddOnRule;
    public function saveAvailabilityRule(int $addOnId, array $data, array $seatClassIds): AddOnRule;
    public function getHistory(): Collection;
    public function recordHistory(array $data): AddOnHistory;
}
