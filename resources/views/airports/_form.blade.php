@php
    $airport = $data ?? null;
    $currentAddress = $airport?->address;
    $statuses = \App\Models\MasterDataItem::query()
        ->whereHas('category', fn ($query) => $query->where('key', 'status'))
        ->where(function ($query) use ($airport) {
            $query->where('is_active', true);

            if ($airport?->status_id) {
                $query->orWhere('id', $airport->status_id);
            }
        })
        ->orderBy('sort_order')
        ->orderBy('value')
        ->get();
    $countries = \App\Models\Country::query()->orderBy('name')->get();
    $selectedCountryId = old('location.country_id', $currentAddress?->country_id);
    $selectedStateId = old('location.state_id', $currentAddress?->state_id);
    $states = \App\Models\State::query()
        ->where('country_id', $selectedCountryId)
        ->orderBy('name')
        ->get();
    $districts = \App\Models\District::query()
        ->where('state_id', $selectedStateId)
        ->whereHas('state', fn ($query) => $query->where('country_id', $selectedCountryId))
        ->orderBy('name')
        ->get();
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    <x-crud.field
        name="name"
        label="Airport name"
        :value="$airport?->name"
        placeholder="Yangon International Airport"
        maxlength="150"
    />
    <x-crud.field
        name="airport_code"
        label="Airport code"
        :value="$airport?->airport_code"
        placeholder="RGN"
        maxlength="3"
        minlength="3"
        hint="Use the airport's three-letter code."
    />

    <div class="space-y-1.5">
        <label for="status_id" class="field-label">Status</label>
        <select id="status_id" name="status_id" class="input-control">
            <option value="">Select status</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->id }}"
                    @selected((string) old('status_id', $airport?->status_id) === (string) $status->id)>
                    {{ $status->label ?: $status->value }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('status_id')" />
    </div>

    <div class="space-y-1.5">
        <label for="location_country_id" class="field-label">Country</label>
        <select id="location_country_id" name="location[country_id]" class="input-control">
            <option value="">Select country</option>
            @foreach ($countries as $country)
                <option value="{{ $country->id }}"
                    @selected((string) $selectedCountryId === (string) $country->id)>
                    {{ $country->name }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('location.country_id')" />
    </div>
    <div class="space-y-1.5">
        <label for="location_state_id" class="field-label">State / Region</label>
        <select
            id="location_state_id"
            name="location[state_id]"
            class="input-control"
            @disabled(!$selectedCountryId)
        >
            <option value="">Select state / region</option>
            @foreach ($states as $state)
                <option value="{{ $state->id }}"
                    @selected((string) $selectedStateId === (string) $state->id)>
                    {{ $state->name }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('location.state_id')" />
    </div>
    <div class="space-y-1.5">
        <label for="location_district_id" class="field-label">District / City</label>
        <select
            id="location_district_id"
            name="location[district_id]"
            class="input-control"
            @disabled(!$selectedStateId)
        >
            <option value="">Select district / city</option>
            @foreach ($districts as $district)
                <option value="{{ $district->id }}"
                    @selected((string) old('location.district_id', $currentAddress?->district_id) === (string) $district->id)>
                    {{ $district->name }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('location.district_id')" />
    </div>
    @php
        $locationFields = [
            ['key' => 'address_line_1', 'label' => 'Address line 1', 'value' => $currentAddress?->address_line_1, 'placeholder' => 'Airport Road', 'maxlength' => 255],
            ['key' => 'address_line_2', 'label' => 'Address line 2', 'value' => $currentAddress?->address_line_2, 'placeholder' => 'Optional', 'maxlength' => 255],
            ['key' => 'building_name', 'label' => 'Building', 'value' => $currentAddress?->building_name, 'maxlength' => 255],
            ['key' => 'unit_number', 'label' => 'Unit number', 'value' => $currentAddress?->unit_number, 'maxlength' => 50],
            ['key' => 'postal_code', 'label' => 'Postal code', 'value' => $currentAddress?->postal_code, 'maxlength' => 20],
            ['key' => 'landmark', 'label' => 'Landmark', 'value' => $currentAddress?->landmark, 'maxlength' => 255],
        ];
    @endphp
    @foreach ($locationFields as $field)
        @php($errorKey = 'location.'.$field['key'])
        <div class="space-y-2">
            <label for="location_{{ $field['key'] }}" class="field-label">{{ $field['label'] }}</label>
            <input
                id="location_{{ $field['key'] }}"
                name="location[{{ $field['key'] }}]"
                type="text"
                value="{{ old($errorKey, $field['value']) }}"
                @if (isset($field['placeholder'])) placeholder="{{ $field['placeholder'] }}" @endif
                maxlength="{{ $field['maxlength'] }}"
                @class([
                    'input-control',
                    'border-rose-300 focus:border-rose-500 focus:ring-rose-500/15' => $errors->has($errorKey),
                ])
                @if ($errors->has($errorKey)) aria-invalid="true" @endif
            >
            <x-input-error :messages="$errors->get($errorKey)" />
        </div>
    @endforeach
    <x-crud.field
        name="timezone"
        label="Timezone"
        :value="$airport?->timezone"
        placeholder="Asia/Yangon"
        maxlength="100"
        hint="Enter a valid IANA timezone identifier."
    />
    <x-crud.field
        name="latitude"
        label="Latitude"
        type="number"
        :value="$airport?->latitude"
        placeholder="16.8661"
        step="any"
        min="-90"
        max="90"
    />
    <x-crud.field
        name="longitude"
        label="Longitude"
        type="number"
        :value="$airport?->longitude"
        placeholder="96.1951"
        step="any"
        min="-180"
        max="180"
    />
    <x-crud.field
        name="description"
        label="Description"
        type="textarea"
        :value="$airport?->description"
        maxlength="2000"
        rows="4"
        class="sm:col-span-2"
    />
</div>

<script>
    (() => {
        const country = document.getElementById('location_country_id');
        const state = document.getElementById('location_state_id');
        const district = document.getElementById('location_district_id');
        const statesUrl = @json(route('address-locations.states', ['country' => '__COUNTRY__']));
        const districtsUrl = @json(route('address-locations.districts', ['state' => '__STATE__']));
        let stateRequest = 0;
        let districtRequest = 0;

        function resetSelect(select, label, disabled = true) {
            select.replaceChildren(new Option(label, ''));
            select.disabled = disabled;
        }

        async function loadOptions(select, url, label, isCurrentRequest) {
            resetSelect(select, 'Loading...', true);

            try {
                const response = await fetch(url, {
                    headers: { 'Accept': 'application/json' },
                });
                if (!response.ok) {
                    throw new Error(`Unable to load ${label.toLowerCase()}.`);
                }

                const rows = await response.json();
                if (!isCurrentRequest()) {
                    return;
                }

                resetSelect(select, label, false);
                rows.forEach(row => {
                    select.add(new Option(row.name, row.id));
                });
            } catch {
                if (isCurrentRequest()) {
                    resetSelect(select, `Unable to load ${label.toLowerCase()}.`, false);
                }
            }
        }

        country.addEventListener('change', () => {
            const request = ++stateRequest;
            ++districtRequest;
            resetSelect(district, 'Select district / city');

            if (!country.value) {
                resetSelect(state, 'Select state / region');
                return;
            }

            loadOptions(
                state,
                statesUrl.replace('__COUNTRY__', encodeURIComponent(country.value)),
                'Select state / region',
                () => request === stateRequest
            );
        });

        state.addEventListener('change', () => {
            const request = ++districtRequest;

            if (!state.value) {
                resetSelect(district, 'Select district');
                return;
            }

            loadOptions(
                district,
                districtsUrl.replace('__STATE__', encodeURIComponent(state.value)),
                'Select district / city',
                () => request === districtRequest
            );
        });
    })();
</script>
