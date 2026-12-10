<?php

namespace App\Services;

use App\Contracts\AddOnInterface;
use App\Models\AddOn;
use App\Models\AddOnPriceRule;
use App\Models\MasterDataItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AddOns extends Common
{
    public function __construct(private AddOnInterface $addOns)
    {
        parent::__construct($addOns);
    }

    public function allByRole(?string $role = null)
    {
        $query = $this->repository->query()->with([
            'airline:id,name,airline_code', 'type:id,key,value,label', 'currency:id,key,value,label',
            'status:id,key,value,label', 'media:id,mediable_id,mediable_type,url,original_filename',
        ])->withCount('bookingAddOns');
        $filters = request()->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'integer', $this->masterDataCategoryRule('add-on-type')],
            'status' => ['nullable', 'integer', $this->masterDataCategoryRule('status')],
        ]);
        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(fn (Builder $query) => $query->where('name', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%"));
        }
        foreach (['type' => 'add_on_type_id', 'status' => 'status_id'] as $filter => $column) {
            if (! empty($filters[$filter])) $query->where($column, $filters[$filter]);
        }
        return $query->orderBy('name')->paginate(15)->withQueryString();
    }

    public function getIndexData(): array
    {
        return [
            'types' => $this->options('add-on-type'), 'statuses' => $this->options('status'),
            'filters' => request()->only(['search', 'type', 'status']),
        ];
    }

    public function managementAddons(): \Illuminate\Support\Collection
    {
        return $this->repository->query()->with(['airline', 'type', 'currency', 'status', 'media'])
            ->withCount('bookingAddOns')->orderBy('name')->get()
            ->map(fn (AddOn $addon) => $this->formatAddon($addon));
    }

    public function dashboardData(): array
    {
        $addons = $this->managementAddons();
        return [
            'totalAddons' => $addons->count(),
            'activeAddons' => $addons->where('status', 'Active')->count(),
            'inactiveAddons' => $addons->where('status', 'Inactive')->count(),
            'totalBookings' => $addons->sum('bookings'),
            'popularAddons' => $addons->sortByDesc('bookings')->take(4)->values(),
        ];
    }

    public function formOptions(): array
    {
        return [
            'types' => $this->options('add-on-type', true), 'currencies' => $this->options('currency', true),
            'statuses' => $this->options('status', true), 'cabins' => $this->options('seat-class', true),
            'airlines' => \App\Models\Airline::query()->orderBy('name')->get(['id', 'name', 'airline_code']),
        ];
    }

    public function formatAddon(AddOn $addon): array
    {
        return [
            'id' => $addon->getKey(), 'name' => $addon->name, 'code' => $addon->code,
            'type' => $addon->type?->value ?? 'Other', 'type_id' => $addon->add_on_type_id,
            'price' => (float) $addon->price, 'currency' => $addon->currency?->value ?? 'USD',
            'currency_id' => $addon->currency_id, 'description' => $addon->description ?? '',
            'status' => $addon->status?->value ?? ($addon->is_active ? 'Active' : 'Inactive'),
            'status_id' => $addon->status_id, 'airline_id' => $addon->airline_id,
            'airlines' => $addon->airline ? [$addon->airline->name] : [],
            'image' => $addon->media->first()?->url,
            'bookings' => (int) ($addon->booking_add_ons_count ?? 0), 'created_at' => $addon->created_at?->toDateString(),
        ];
    }

    public function priceRules(): \Illuminate\Support\Collection
    {
        return $this->addOns->getPriceRules()->map(fn (AddOnPriceRule $rule) => [
            'id' => $rule->id, 'addon_id' => $rule->add_on_id, 'airline_id' => $rule->airline_id,
            'airline' => $rule->airline?->name ?? 'Deleted airline', 'price' => (float) $rule->price,
            'effective_from' => $rule->effective_from->toDateString(), 'effective_to' => $rule->effective_to?->toDateString(),
            'status_id' => $rule->status_id, 'status' => $rule->status?->value ?? $rule->status?->label ?? 'Unknown',
        ]);
    }

    public function createPriceRule(array $data): AddOnPriceRule
    {
        return DB::transaction(function () use ($data): AddOnPriceRule {
            $rule = $this->addOns->createPriceRule($data);
            $this->recordHistory($rule->add_on_id, 'Added airline price rule');
            return $rule;
        });
    }

    public function deletePriceRule(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $rule = $this->addOns->findPriceRule($id);
            $this->recordHistory($rule->add_on_id, 'Deleted airline price rule');
            $this->addOns->deletePriceRule($id);
        });
    }

    public function rulesFor(int $addOnId): array
    {
        $rule = $this->addOns->getAvailabilityRule($addOnId);
        $cabins = $rule?->cabins ?? $this->options('seat-class', true);
        return ['cabins' => $cabins->pluck('id')->all(), 'cabin_labels' => $cabins->map(fn ($cabin) => $cabin->value)->all(), 'promo_fares' => (bool) ($rule?->promo_fares ?? false)];
    }

    public function updateRules(int $addOnId, array $data): void
    {
        DB::transaction(function () use ($addOnId, $data): void {
            $this->addOns->saveAvailabilityRule($addOnId, ['promo_fares' => (bool) ($data['promo_fares'] ?? false)], $data['cabins']);
            $this->recordHistory($addOnId, 'Updated add-on rules');
        });
    }

    public function history(): array
    {
        return $this->addOns->getHistory()->map(fn ($entry) => [
            'date' => $entry->created_at->toDateTimeString(),
            'user' => $entry->user?->first_name ?: $entry->user?->name ?: 'Deleted user',
            'action' => $entry->action, 'addon' => $entry->add_on_name,
        ])->all();
    }

    public function recordHistory(?int $addOnId, string $action, ?string $name = null): void
    {
        $addon = $addOnId ? $this->repository->query()->withTrashed()->find($addOnId) : null;
        $this->addOns->recordHistory([
            'add_on_id' => $addOnId, 'add_on_name' => $name ?? $addon?->name ?? 'Add-on',
            'user_id' => auth()->id(), 'action' => $action,
        ]);
    }

    public function masterDataCategoryRule(string $key): \Illuminate\Validation\Rules\Exists
    {
        return Rule::exists('master_data_items', 'id')->where(fn ($query) =>
            $query->whereIn('master_data_category_id', DB::table('master_data_categories')->select('id')->where('key', $key))
        );
    }

    private function options(string $key, bool $activeOnly = false)
    {
        $query = MasterDataItem::query()->whereHas('category', fn ($category) => $category->where('key', $key));
        if ($activeOnly) $query->where('is_active', true);
        return $query->orderBy('sort_order')->get(['id', 'value', 'label']);
    }

    public function create(array $data): \Illuminate\Database\Eloquent\Model
    {
        return DB::transaction(function () use ($data) {
            $addon = parent::create($this->syncActiveFlag($data));
            $this->recordHistory((int) $addon->getKey(), 'Added add-on');
            return $addon;
        });
    }

    public function update(int $id, array $data): \Illuminate\Database\Eloquent\Model
    {
        return DB::transaction(function () use ($id, $data) {
            $addon = parent::update($id, $this->syncActiveFlag($data));
            $this->recordHistory($id, 'Updated add-on');
            return $addon;
        });
    }

    public function delete(int $id): bool
    {
        return DB::transaction(function () use ($id): bool {
            $this->recordHistory($id, 'Deleted add-on');
            return parent::delete($id);
        });
    }

    public function updateStatuses(array $values): void
    {
        $statuses = MasterDataItem::query()->whereHas('category', fn ($query) => $query->where('key', 'status'))
            ->whereIn('value', array_values($values))->get()->keyBy('value');
        foreach ($values as $id => $value) {
            $addon = $this->repository->findById((int) $id);
            $status = $statuses->get($value);
            abort_if($status === null, 422);
            if ((int) $addon->status_id !== (int) $status->id) {
                $addon->update(['status_id' => $status->id, 'is_active' => $status->key === 'active']);
                $this->recordHistory((int) $id, 'Changed status to '.$value);
            }
        }
    }

    private function syncActiveFlag(array $data): array
    {
        if (isset($data['status_id'])) {
            $status = MasterDataItem::query()->whereHas('category', fn ($query) => $query->where('key', 'status'))
                ->find($data['status_id']);
            $data['is_active'] = $status?->key === 'active';
        }
        return $data;
    }
}
