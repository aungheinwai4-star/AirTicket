<?php

namespace App\Repositories;

use App\Contracts\SeatManagementInterface;
use App\Models\Aircraft;
use App\Models\MasterDataItem;
use App\Models\SeatLayout;
use App\Models\SeatRule;
use Illuminate\Support\Collection;

class SeatManagementRepository extends BaseRepository implements SeatManagementInterface
{
    public function __construct() { parent::__construct('SeatLayout'); }

    public function aircraftOptions(): Collection
    {
        return Aircraft::query()->whereHas('status', fn ($q) => $q->where('key', 'active')->whereHas('category', fn ($c) => $c->where('key', 'status')))
            ->with('airline:id,name,airline_code')->orderBy('model')->get(['id', 'airline_id', 'aircraft_code', 'model']);
    }

    public function cabinOptions(): Collection { return $this->masterOptions('seat-class'); }
    public function seatTypeOptions(): Collection { return $this->masterOptions('seat-type'); }

    public function layouts()
    {
        return SeatLayout::query()->with(['aircraft.airline', 'seatMap']);
    }

    public function rules()
    {
        return SeatRule::query()->with('seatClass')->orderBy('name');
    }

    private function masterOptions(string $category)
    {
        return MasterDataItem::query()->where('is_active', true)
            ->whereHas('category', fn ($q) => $q->where('key', $category))
            ->orderBy('sort_order')->orderBy('value')->get(['id', 'key', 'value', 'label']);
    }
}
