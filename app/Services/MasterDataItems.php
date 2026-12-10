<?php

namespace App\Services;

use App\Contracts\MasterDataItemInterface;
use App\Models\MasterDataItem;
use Illuminate\Database\Eloquent\Collection;

class MasterDataItems extends Common
{
    protected $masterDataItem;

    public function __construct(MasterDataItemInterface $masterDataItem)
    {
        parent::__construct($masterDataItem);

        $this->masterDataItem = $masterDataItem;
    }

    public function activeForCategory(string $categoryKey): Collection
    {
        return $this->masterDataItem->activeForCategory($categoryKey);
    }

    public function findActiveByCategoryAndKey(string $categoryKey, string $key): ?MasterDataItem
    {
        return $this->masterDataItem->findActiveByCategoryAndKey($categoryKey, $key);
    }
}
