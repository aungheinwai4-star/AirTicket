<?php

namespace App\Contracts;

use Illuminate\Database\Eloquent\Collection;
use App\Models\MasterDataItem;

interface MasterDataItemInterface extends BaseInterface
{
    public function activeForCategory(string $categoryKey): Collection;

    public function findActiveByCategoryAndKey(string $categoryKey, string $key): ?MasterDataItem;
}
