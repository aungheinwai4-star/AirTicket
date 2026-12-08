@php
    $seat = $data ?? null;
@endphp

@if ($aircraft->isEmpty())
    <div role="alert" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        No active aircraft are available. <a class="font-semibold underline" href="{{ route('role.aircraft.create') }}">Add an aircraft</a> before assigning seats.
    </div>
@endif

<div class="grid gap-5 sm:grid-cols-2">
    <div class="space-y-1.5">
        <label for="aircraft_id" class="field-label">Aircraft</label>
        <select id="aircraft_id" name="aircraft_id" class="input-control" required>
            <option value="">Select aircraft</option>
            @foreach ($aircraft as $aircraftOption)
                <option value="{{ $aircraftOption->id }}"
                    @selected((string) old('aircraft_id', $seat?->aircraft_id) === (string) $aircraftOption->id)>
                    {{ $aircraftOption->aircraft_code }} — {{ $aircraftOption->model }}
                    ({{ $aircraftOption->airline?->name }})
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('aircraft_id')" />
    </div>

    <x-crud.field
        name="seat_number"
        label="Seat number"
        :value="$seat?->seat_number"
        placeholder="12A"
        maxlength="10"
        is-required
        hint="Seat numbers such as 12A automatically set row 12 and column A."
    />

    <div class="space-y-1.5">
        <label for="seat_class_id" class="field-label">Cabin class</label>
        <select id="seat_class_id" name="seat_class_id" class="input-control" required>
            <option value="">Select cabin class</option>
            @foreach ($seatClasses as $seatClass)
                <option value="{{ $seatClass->id }}"
                    @selected((string) old('seat_class_id', $seat?->seat_class_id) === (string) $seatClass->id)>
                    {{ $seatClass->label ?: $seatClass->value }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('seat_class_id')" />
    </div>

    <div class="space-y-1.5">
        <label for="seat_type_id" class="field-label">Seat type</label>
        <select id="seat_type_id" name="seat_type_id" class="input-control">
            <option value="">No seat type</option>
            @foreach ($seatTypes as $seatType)
                <option value="{{ $seatType->id }}"
                    @selected((string) old('seat_type_id', $seat?->seat_type_id) === (string) $seatType->id)>
                    {{ $seatType->label ?: $seatType->value }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('seat_type_id')" />
    </div>

    <x-crud.field
        name="row_number"
        label="Row number"
        type="number"
        :value="$seat?->row_number"
        min="1"
        hint="Automatically derived from standard seat numbers; otherwise optional."
    />

    <x-crud.field
        name="seat_column"
        label="Seat column"
        :value="$seat?->seat_column"
        placeholder="A"
        maxlength="5"
        hint="Automatically derived from standard seat numbers; otherwise optional."
    />

    <div class="space-y-1.5">
        <label for="is_active" class="field-label">Availability</label>
        <select id="is_active" name="is_active" class="input-control">
            <option value="1" @selected((string) old('is_active', $seat?->is_active ?? 1) === '1')>Active</option>
            <option value="0" @selected((string) old('is_active', $seat?->is_active ?? 1) === '0')>Inactive</option>
        </select>
        <x-input-error :messages="$errors->get('is_active')" />
    </div>
</div>
