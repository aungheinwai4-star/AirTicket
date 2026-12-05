@php
    $airline = $data ?? null;
    $statuses = \App\Models\MasterDataItem::query()
        ->whereHas('category', fn ($query) => $query->where('key', 'status'))
        ->where(function ($query) use ($airline) {
            $query->where('is_active', true);

            if ($airline?->status_id) {
                $query->orWhereKey($airline->status_id);
            }
        })
        ->orderBy('sort_order')
        ->orderBy('value')
        ->get();
    $currentImage = $airline?->media?->first();
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    <x-crud.field
        name="name"
        label="Airline name"
        :value="$airline?->name"
        placeholder="Example Airlines"
        maxlength="150"
        is-required
    />
    <x-crud.field
        name="airline_code"
        label="Airline code"
        :value="$airline?->airline_code"
        placeholder="ABC"
        maxlength="3"
        minlength="3"
        is-required
        hint="Use the airline's three-letter code."
    />

    <div class="space-y-1.5">
        <label for="status_id" class="field-label">
            Status
            <span class="ml-1 text-rose-600" aria-hidden="true">*</span>
            <span class="sr-only">(required)</span>
        </label>
        <select id="status_id" name="status_id" class="input-control" required>
            <option value="">Select status</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->id }}"
                    @selected((string) old('status_id', $airline?->status_id) === (string) $status->id)>
                    {{ $status->label ?: $status->value }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('status_id')" />
    </div>

    <x-crud.image-upload
        name="image"
        label="Airline logo"
        :current-name="$currentImage?->original_filename"
        class="sm:col-span-2"
    />

    <x-crud.field
        name="description"
        label="Description"
        type="textarea"
        :value="$airline?->description"
        maxlength="2000"
        rows="4"
        class="sm:col-span-2"
    />
</div>
