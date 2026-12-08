@php
    $aircraft = $data ?? null;
    $airlines = \App\Models\Airline::query()
        ->where(function ($query) use ($aircraft) {
            $query->whereHas('status', fn ($status) => $status
                ->where('key', 'active')
                ->whereHas('category', fn ($category) => $category->where('key', 'status')));

            if ($aircraft?->airline_id) {
                $query->orWhere('id', $aircraft->airline_id);
            }
        })
        ->orderBy('name')
        ->get(['id', 'name', 'airline_code']);
    $statuses = \App\Models\MasterDataItem::query()
        ->whereHas('category', fn ($query) => $query->where('key', 'status'))
        ->where(function ($query) use ($aircraft) {
            $query->where('is_active', true);

            if ($aircraft?->status_id) {
                $query->orWhere('id', $aircraft->status_id);
            }
        })
        ->orderBy('sort_order')
        ->orderBy('value')
        ->get();
    $currentImage = $aircraft?->media?->first();
    $currentImageUrl = null;

    if ($currentImage && \Illuminate\Support\Facades\Storage::disk('private')->exists($currentImage->url)) {
        $imageMimeType = $currentImage->mime_type
            ?: \Illuminate\Support\Facades\Storage::disk('private')->mimeType($currentImage->url)
            ?: 'application/octet-stream';
        $currentImageUrl = 'data:'.$imageMimeType.';base64,'.base64_encode(
            \Illuminate\Support\Facades\Storage::disk('private')->get($currentImage->url)
        );
    }
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    <div class="space-y-1.5">
        <label for="airline_id" class="field-label">Airline</label>
        <select id="airline_id" name="airline_id" class="input-control">
            <option value="">Select airline</option>
            @foreach ($airlines as $airline)
                <option value="{{ $airline->id }}"
                    @selected((string) old('airline_id', $aircraft?->airline_id) === (string) $airline->id)>
                    {{ $airline->name }} ({{ $airline->airline_code }})
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('airline_id')" />
    </div>
    <x-crud.field
        name="aircraft_code"
        label="Aircraft code / registration"
        :value="$aircraft?->aircraft_code"
        placeholder="XY-1234"
        maxlength="50"
    />
    <x-crud.field
        name="model"
        label="Aircraft model"
        :value="$aircraft?->model"
        placeholder="Boeing 737-800"
        maxlength="100"
    />
    <x-crud.field
        name="manufacturer"
        label="Manufacturer"
        :value="$aircraft?->manufacturer"
        placeholder="Boeing"
        maxlength="100"
    />

    <div class="space-y-1.5">
        <label for="status_id" class="field-label">Status</label>
        <select id="status_id" name="status_id" class="input-control">
            <option value="">Select status</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->id }}"
                    @selected((string) old('status_id', $aircraft?->status_id) === (string) $status->id)>
                    {{ $status->label ?: $status->value }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('status_id')" />
    </div>

    <x-crud.image-upload
        name="image"
        label="Aircraft image"
        :current-url="$currentImageUrl"
        :current-name="$currentImage?->original_filename"
        class="sm:col-span-2"
    />

    <x-crud.field
        name="description"
        label="Description"
        type="textarea"
        :value="$aircraft?->description"
        maxlength="2000"
        rows="4"
        class="sm:col-span-2"
    />
</div>
