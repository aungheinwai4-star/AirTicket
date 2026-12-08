@php
    $selectedBookingId = old('booking_id', $passenger?->booking_id);
    $selectedGenderId = old('gender_id', $passenger?->gender_id);
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    <div class="space-y-1.5 sm:col-span-2">
        <label for="booking_id" class="field-label">Booking</label>
        <select id="booking_id" name="booking_id" class="input-control" required>
            <option value="">Select booking</option>
            @foreach ($bookings as $booking)
                <option value="{{ $booking->id }}" @selected((string) $selectedBookingId === (string) $booking->id)>
                    {{ $booking->booking_reference }} — {{ $booking->flight?->flight_number ?: 'No flight' }}
                    ({{ $booking->user?->name ?: $booking->user?->email ?: 'Customer unavailable' }})
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('booking_id')" />
    </div>

    <div class="space-y-1.5">
        <label for="first_name" class="field-label">First name</label>
        <input id="first_name" name="first_name" type="text" maxlength="100" required class="input-control" value="{{ old('first_name', $passenger?->first_name) }}">
        <x-input-error :messages="$errors->get('first_name')" />
    </div>

    <div class="space-y-1.5">
        <label for="last_name" class="field-label">Last name</label>
        <input id="last_name" name="last_name" type="text" maxlength="100" required class="input-control" value="{{ old('last_name', $passenger?->last_name) }}">
        <x-input-error :messages="$errors->get('last_name')" />
    </div>

    <div class="space-y-1.5">
        <label for="gender_id" class="field-label">Gender</label>
        <select id="gender_id" name="gender_id" class="input-control">
            <option value="">Not specified</option>
            @foreach ($genders as $gender)
                <option value="{{ $gender->id }}" @selected((string) $selectedGenderId === (string) $gender->id)>
                    {{ $gender->label ?: $gender->value }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('gender_id')" />
    </div>

    <div class="space-y-1.5">
        <label for="date_of_birth" class="field-label">Date of birth</label>
        <input id="date_of_birth" name="date_of_birth" type="date" max="{{ now()->toDateString() }}" class="input-control" value="{{ old('date_of_birth', $passenger?->date_of_birth?->toDateString()) }}">
        <x-input-error :messages="$errors->get('date_of_birth')" />
    </div>

    <div class="space-y-1.5">
        <label for="passport_number" class="field-label">Passport number</label>
        <input id="passport_number" name="passport_number" type="text" maxlength="50" class="input-control" value="{{ old('passport_number', $passenger?->passport_number) }}">
        <x-input-error :messages="$errors->get('passport_number')" />
    </div>

    <div class="space-y-1.5">
        <label for="nationality" class="field-label">Nationality</label>
        <input id="nationality" name="nationality" type="text" maxlength="100" class="input-control" value="{{ old('nationality', $passenger?->nationality) }}">
        <x-input-error :messages="$errors->get('nationality')" />
    </div>

    <div class="space-y-1.5">
        <label for="phone" class="field-label">Phone</label>
        <input id="phone" name="phone" type="tel" maxlength="30" class="input-control" value="{{ old('phone', $passenger?->phone) }}">
        <x-input-error :messages="$errors->get('phone')" />
    </div>

    <div class="space-y-1.5 sm:col-span-2">
        <label for="email" class="field-label">Email</label>
        <input id="email" name="email" type="email" maxlength="150" class="input-control" value="{{ old('email', $passenger?->email) }}">
        <x-input-error :messages="$errors->get('email')" />
    </div>
</div>
