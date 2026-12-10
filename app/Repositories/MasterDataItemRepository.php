<?php

namespace App\Repositories;

use App\Contracts\MasterDataItemInterface;
use App\Models\MasterDataItem;
use Illuminate\Database\Eloquent\Collection;

class MasterDataItemRepository extends BaseRepository implements MasterDataItemInterface
{
    public function __construct()
    {
        parent::__construct('MasterDataItem');
    }

    public function activeForCategory(string $categoryKey): Collection
    {
        return $this->query()
            ->where('is_active', true)
            ->whereHas('category', fn ($category) => $category
                ->where('key', $categoryKey)
                ->where('is_active', true))
            ->orderBy('sort_order')
            ->orderBy('value')
            ->get(['id', 'key', 'value', 'label']);
    }

    public function findActiveByCategoryAndKey(string $categoryKey, string $key): ?MasterDataItem
    {
        /** @var MasterDataItem|null $item */
        $item = $this->query()
            ->where('key', $key)
            ->where('is_active', true)
            ->whereHas('category', fn ($category) => $category
                ->where('key', $categoryKey)
                ->where('is_active', true))
            ->first();

        return $item;
    }
}
