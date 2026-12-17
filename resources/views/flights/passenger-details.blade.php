@extends('layouts.public')

@section('title', 'Passenger Details')

@section('content')
@php
    $departureDate = \Illuminate\Support\Carbon::parse($flightSearch['depart_date']);
    $outboundFare = $selectedFlights['outbound']->fares->first();
    $passengerFormValues = collect($passengers)->map(function ($type, $index) use ($savedPassengers) {
        $savedPassenger = $savedPassengers?->get($index);

        return [
            'title' => old("passengers.{$index}.title", $savedPassenger?->title ?? ''),
            'firstName' => old("passengers.{$index}.first_name", $savedPassenger?->first_name ?? ''),
            'lastName' => old("passengers.{$index}.last_name", $savedPassenger?->last_name ?? ''),
            'hasNoGivenName' => (bool) old("passengers.{$index}.has_no_given_name", $savedPassenger?->has_no_given_name ?? false),
            'dateOfBirth' => old("passengers.{$index}.date_of_birth", $savedPassenger?->date_of_birth?->toDateString() ?? ''),
            'gender' => old("passengers.{$index}.gender", $savedPassenger?->gender?->key ?? ''),
            'nationality' => old("passengers.{$index}.nationality", $savedPassenger?->nationality ?? ''),
            'passportNumber' => old("passengers.{$index}.passport_number", $savedPassenger?->passport_number ?? ''),
            'passportIssuePlace' => old("passengers.{$index}.passport_issue_place", $savedPassenger?->passport_issue_place ?? ''),
            'passportExpiry' => old("passengers.{$index}.passport_expiry", $savedPassenger?->passport_expiry?->toDateString() ?? ''),
        ];
    })->values()->all();
    $contactFormValues = [
        'marketing' => (bool) old('contact.marketing', $savedBooking?->marketing_opt_in ?? true),
        'noMobile' => (bool) old('contact.no_mobile', $savedBooking?->has_no_mobile ?? false),
        'phoneCountryCode' => old('contact.phone_country_code', $savedBooking?->contact_phone_country_code ?? ''),
        'phone' => old('contact.phone', $savedBooking?->contact_phone ?? ''),
        'updates' => old('contact.updates', $savedBooking?->contact_updates ?? 'sms'),
    ];
@endphp

<section
    x-data="{
        showPassengerConfirmation: false,
        passengerDetails: @js($passengerFormValues),
        displayPassengerName(passenger, index) {
            const name = [passenger.title, passenger.firstName, passenger.lastName].filter(Boolean).join(' ');
            return name || 'Passenger ' + (index + 1);
        }
    }"
    @keydown.escape.window="showPassengerConfirmation = false"
    class="min-h-[calc(100vh-172px)] bg-[#f5f8fc] pb-12"
>
    <form method="POST" action="{{ route('flights.passenger-details.store') }}">
        @csrf
        @foreach ($flightSearch as $key => $value)
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endforeach
        <input type="hidden" name="outbound_flight_id" value="{{ $selectedFlights['outbound']->id }}">
        @if (isset($selectedFlights['return']))
            <input type="hidden" name="return_flight_id" value="{{ $selectedFlights['return']->id }}">
        @endif
        @if ($savedBooking)
            <input type="hidden" name="booking_id" value="{{ $savedBooking->getKey() }}">
        @endif
    <div class="mx-auto max-w-[1080px] px-4 pb-12 pt-8 sm:px-6 lg:px-0">
        @if ($errors->any())
            <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <p class="font-semibold">Please review the passenger details:</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <a href="{{ route('home', $flightSearch) }}#results" class="inline-flex items-center gap-2 text-sm font-medium text-[#1265d8] hover:underline">
            <span aria-hidden="true">‹</span> Back to flights
        </a>

        <header class="mt-7 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-semibold tracking-tight text-[#0b315f] sm:text-4xl">Passenger details</h1>
                <p class="mt-2 text-sm text-slate-500">Enter each passenger's details exactly as shown on their travel documents.</p>
            </div>
        </header>

        <div class="mt-5 grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_320px]">
            <div class="space-y-5">
            @foreach ($passengers as $index => $passengerType)
                <article class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm shadow-slate-900/[0.02]">
                    <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                        <span class="flex h-11 w-11 items-center justify-center rounded-full bg-blue-50 text-[#0b4ab4]">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 21v-1.5a7 7 0 0 1 14 0V21"/></svg>
                        </span>
                        <h2 class="text-base font-bold text-[#0b4ab4]">Passenger {{ $index + 1 }} <span class="font-medium text-slate-700">- {{ $passengerType }}</span></h2>
                    </div>

                    <div class="space-y-7 p-5 sm:p-6">
                        <section x-data="{ noGivenName: @js($passengerFormValues[$index]['hasNoGivenName']) }">
                            <h3 class="text-sm font-bold text-slate-800">Personal details</h3>
                            <p class="mt-2 text-sm text-[#1265d8]">Tips on entering your name</p>
                            <div class="mt-5 grid gap-4 sm:grid-cols-3">
                                <label class="block text-xs font-medium text-slate-600">
                                    Title
                                    <select name="passengers[{{ $index }}][title]" x-model="passengerDetails[{{ $index }}].title" class="mt-1.5 block h-12 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-800 focus:border-blue-400 focus:ring-blue-400">
                                        <option value="" @selected($passengerFormValues[$index]['title'] === '')>Title</option>
                                        @foreach ($titleOptions as $title)
                                            <option value="{{ $title->key }}" @selected($passengerFormValues[$index]['title'] === $title->key)>{{ $title->label }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="block text-xs font-medium text-slate-600">
                                    First/Given name (as in passport)
                                    <input name="passengers[{{ $index }}][first_name]" type="text" value="{{ $passengerFormValues[$index]['firstName'] }}" autocomplete="given-name" x-model.trim="passengerDetails[{{ $index }}].firstName" :disabled="noGivenName" :required="!noGivenName" class="mt-1.5 block h-12 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-800 focus:border-blue-400 focus:ring-blue-400 disabled:opacity-50">
                                </label>
                                <label class="block text-xs font-medium text-slate-600">
                                    Last/Family name (as in passport)
                                    <input name="passengers[{{ $index }}][last_name]" type="text" value="{{ $passengerFormValues[$index]['lastName'] }}" autocomplete="family-name" x-model.trim="passengerDetails[{{ $index }}].lastName" required class="mt-1.5 block h-12 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-800 focus:border-blue-400 focus:ring-blue-400">
                                </label>
                            </div>
                            <label class="mt-3 inline-flex items-center gap-2 text-sm text-slate-600">
                                <input type="checkbox" name="passengers[{{ $index }}][has_no_given_name]" value="1" x-model="passengerDetails[{{ $index }}].hasNoGivenName" @change="noGivenName = $event.target.checked" @checked($passengerFormValues[$index]['hasNoGivenName']) class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                I do not have a first/given name in my passport
                            </label>
                            <div class="mt-5 grid gap-4 sm:grid-cols-3">
                                <label class="block text-xs font-medium text-slate-600">
                                    Date of birth
                                    <input name="passengers[{{ $index }}][date_of_birth]" type="date" value="{{ $passengerFormValues[$index]['dateOfBirth'] }}" required class="mt-1.5 block h-12 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-800 focus:border-blue-400 focus:ring-blue-400">
                                </label>
                                <fieldset class="text-xs font-medium text-slate-600">
                                    <legend>Gender</legend>
                                    <div class="mt-4 flex items-center gap-5">
                                        @foreach ($genderOptions as $genderIndex => $gender)
                                            <label class="inline-flex items-center gap-2 text-sm font-normal text-slate-700">
                                                <input type="radio" name="passengers[{{ $index }}][gender]" value="{{ $gender->key }}" @checked($passengerFormValues[$index]['gender'] === $gender->key) @required($genderIndex === 0) class="border-slate-300 text-blue-600 focus:ring-blue-500">
                                                {{ $gender->label }}
                                            </label>
                                        @endforeach
                                    </div>
                                </fieldset>
                            </div>
                        </section>
                        <section class="border-t border-slate-200 pt-6">
                            <h3 class="text-sm font-bold text-slate-800">Passport details <span class="text-slate-400" title="Enter details exactly as printed on the passport.">ⓘ</span></h3>
                            <div class="mt-5 grid gap-4 sm:grid-cols-3">
                                <label class="block text-xs font-medium text-slate-600">
                                    Nationality
                                    <select name="passengers[{{ $index }}][nationality]" class="mt-1.5 block h-12 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-800 focus:border-blue-400 focus:ring-blue-400">
                                        <option value="">Nationality</option>
                                        @foreach ($countries as $country)
                                            <option value="{{ $country->iso2 }}" @selected($passengerFormValues[$index]['nationality'] === $country->iso2)>{{ $country->name }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="block text-xs font-medium text-slate-600">
                                    Passport number
                                    <input name="passengers[{{ $index }}][passport_number]" type="text" value="{{ $passengerFormValues[$index]['passportNumber'] }}" autocomplete="off" class="mt-1.5 block h-12 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-800 focus:border-blue-400 focus:ring-blue-400">
                                </label>
                                <label class="block text-xs font-medium text-slate-600">
                                    Place of issue
                                    <input name="passengers[{{ $index }}][passport_issue_place]" type="text" value="{{ $passengerFormValues[$index]['passportIssuePlace'] }}" class="mt-1.5 block h-12 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-800 focus:border-blue-400 focus:ring-blue-400">
                                </label>
                                <label class="block text-xs font-medium text-slate-600">
                                    Passport expiry date
                                    <input name="passengers[{{ $index }}][passport_expiry]" type="date" value="{{ $passengerFormValues[$index]['passportExpiry'] }}" class="mt-1.5 block h-12 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-800 focus:border-blue-400 focus:ring-blue-400">
                                </label>
                            </div>
                        </section>

                    </div>
                </article>
            @endforeach

            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.02] sm:p-6">
                <h2 class="text-base font-bold text-slate-900">Contact details <span class="text-slate-400" title="We use these details for booking updates.">ⓘ</span></h2>
                <p class="mt-4 text-sm text-slate-600">Booking updates will be sent to your account email after you sign in before payment.</p>
                <div class="mt-5">
                    <p class="text-sm font-semibold text-slate-800">Communication preferences:</p>
                    <label class="mt-3 inline-flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="contact[marketing]" value="1" @checked($contactFormValues['marketing']) class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        I want to receive the latest news and offers from AIRNOVA and partners.
                    </label>
                    <p class="mt-4 text-sm text-slate-600">Please review our <span class="font-medium text-[#1265d8]">Privacy Policy</span> to understand how we handle your data.</p>
                </div>

                <section x-data="{ noMobile: @js((bool) old('contact.no_mobile', false)) }" class="mt-7">
                    <h3 class="text-base font-bold text-slate-900">Phone number</h3>
                    <label class="mt-3 inline-flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="contact[no_mobile]" value="1" @checked($contactFormValues['noMobile']) @change="noMobile = $event.target.checked" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        I don't have a mobile number
                    </label>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <label class="block text-xs font-medium text-slate-600">
                            Phone country code
                            <input name="contact[phone_country_code]" type="text" value="{{ $contactFormValues['phoneCountryCode'] }}" autocomplete="tel-country-code" placeholder="Country calling code" :disabled="noMobile" class="mt-1.5 block h-12 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-800 focus:border-blue-400 focus:ring-blue-400 disabled:opacity-50">
                        </label>
                        <label class="block text-xs font-medium text-slate-600">
                            Mobile number
                            <input name="contact[phone]" type="tel" value="{{ $contactFormValues['phone'] }}" autocomplete="tel" placeholder="Mobile number" :disabled="noMobile" class="mt-1.5 block h-12 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-800 focus:border-blue-400 focus:ring-blue-400 disabled:opacity-50">
                        </label>
                    </div>
                    <fieldset class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-slate-700">
                        <legend class="sr-only">Flight update delivery method</legend>
                        <span>Send me flight updates via:</span>
                        <label class="inline-flex items-center gap-2"><input type="radio" name="contact[updates]" value="sms" @checked($contactFormValues['updates'] === 'sms') class="border-slate-300 text-blue-600 focus:ring-blue-500"> Text Messages</label>
                        <label class="inline-flex items-center gap-2"><input type="radio" name="contact[updates]" value="whatsapp" @checked($contactFormValues['updates'] === 'whatsapp') class="border-slate-300 text-blue-600 focus:ring-blue-500"> WhatsApp <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span></label>
                    </fieldset>
                </section>
            </section>

            <div class="text-right">
                <button type="button" @click="showPassengerConfirmation = true" class="inline-flex min-h-12 items-center justify-center rounded-lg bg-[#1265d8] px-7 text-xs font-extrabold tracking-widest text-white shadow-lg shadow-blue-900/10 transition hover:bg-blue-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                    NEXT: SEAT SELECTION
                </button>
            </div>
            </div>

            <aside class="lg:sticky lg:top-24">
                <section class="rounded border border-slate-200 bg-white p-5 shadow-sm" aria-labelledby="flight-summary-title">
                    <h2 id="flight-summary-title" class="text-base font-bold text-[#0b347b]">Flight summary</h2>
                    <p class="mt-2 text-sm text-slate-600">Your selected itinerary for this booking.</p>

                    <div class="mt-4 divide-y divide-slate-100">
                        @foreach ($selectedFlights as $direction => $flight)
                            @php
                                $fare = $flight->fares->first();
                                $isReturn = $direction === 'return';
                            @endphp
                            <article class="py-4 first:pt-0 last:pb-0">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="rounded-full bg-blue-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-[#1265d8]">
                                        {{ $isReturn ? 'Return flight' : 'Outbound flight' }}
                                    </span>
                                    <span class="text-xs font-semibold text-slate-500">{{ $flight->departure_datetime->format('D, d M') }}</span>
                                </div>

                                <div class="mt-4 flex items-center gap-3">
                                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sm font-extrabold text-[#0757b9]">
                                        {{ $flight->airline->airline_code }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-bold text-slate-900">{{ $flight->airline->name }}</p>
                                        <p class="mt-0.5 text-xs text-slate-500">Flight {{ $flight->flight_number }}</p>
                                    </div>
                                </div>

                                <div class="mt-4 grid grid-cols-[auto_minmax(72px,1fr)_auto] items-center gap-2">
                                    <div class="min-w-0">
                                        <p class="text-xl font-extrabold leading-none tracking-tight text-slate-900">{{ $flight->departure_datetime->format('H:i') }}</p>
                                        <p class="mt-2 text-xs font-bold text-[#0b315f]">{{ $flight->departureAirport->airport_code }}</p>
                                    </div>
                                    <div class="flex flex-col items-center">
                                        <span class="mb-2 whitespace-nowrap text-[10px] font-semibold text-slate-500">{{ $flight->duration_label }}</span>
                                        <div class="flex w-full items-center">
                                            <span class="h-2 w-2 shrink-0 rounded-full bg-[#1265d8]"></span>
                                            <span class="h-px flex-1 bg-sky-300"></span>
                                            <svg class="h-4 w-4 shrink-0 text-[#1265d8]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m3 12 8-2 8-7 2 2-6 8 2 8-2 1-5-7-5-1z"/></svg>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-xl font-extrabold leading-none tracking-tight text-slate-900">{{ $flight->arrival_datetime->format('H:i') }}</p>
                                        <p class="mt-2 text-xs font-bold text-[#0b315f]">{{ $flight->arrivalAirport->airport_code }}</p>
                                    </div>
                                </div>

                                <div class="mt-5 flex items-center justify-between rounded-xl bg-slate-50 px-3 py-3">
                                    <div>
                                        <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Cabin</p>
                                        <p class="mt-0.5 text-xs font-bold text-slate-700">{{ $fare?->seatClass?->label ?? $fare?->seatClass?->value ?? 'Standard' }}</p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Fare per passenger</p>
                                        <p class="mt-0.5 text-sm font-extrabold text-[#1265d8]">
                                            {{ $fare?->currency?->value ?? '' }}
                                            {{ $fare ? number_format((float) $fare->total_fare, 2) : 'Unavailable' }}
                                        </p>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>

                </section>
            </aside>
        </div>
    </div>

    <div
        x-cloak
        x-show="showPassengerConfirmation"
        x-transition.opacity
        @click.self="showPassengerConfirmation = false"
        class="fixed inset-0 z-[100] flex items-center justify-center bg-black/60 p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="passenger-confirmation-title"
    >
        <section x-transition class="relative max-h-[calc(100vh-2rem)] w-full max-w-[665px] overflow-y-auto bg-white px-7 py-7 shadow-2xl sm:px-10 sm:py-8">
            <button type="button" @click="showPassengerConfirmation = false" aria-label="Close confirmation" class="absolute right-3 top-3 flex h-8 w-8 items-center justify-center text-2xl font-light text-slate-500 transition hover:text-slate-900">
                <span aria-hidden="true">×</span>
            </button>
            <h2 id="passenger-confirmation-title" class="font-serif text-2xl font-medium text-[#0b347b]">Confirm passengers</h2>

            <div class="mt-5 space-y-4 text-sm">
                <template x-for="(passenger, index) in passengerDetails" :key="index">
                    <div class="grid grid-cols-[132px_minmax(0,1fr)] gap-4">
                        <span class="text-slate-500">Passenger <span x-text="index + 1"></span>:</span>
                        <strong class="font-bold text-slate-900" x-text="displayPassengerName(passenger, index)"></strong>
                    </div>
                </template>
                <div class="grid grid-cols-[132px_minmax(0,1fr)] gap-4">
                    <span class="text-slate-500">Email Address:</span>
                    <strong class="break-all font-bold text-slate-900">{{ auth()->user()?->email ?? 'Added after sign in before payment' }}</strong>
                </div>
            </div>

            <p class="mt-5 bg-slate-100 px-4 py-4 text-xs font-medium text-[#0b347b]">Please review the passenger details before continuing to seat selection.</p>

            <div class="mt-5 flex justify-end gap-1">
                <button type="button" @click="showPassengerConfirmation = false" class="min-h-10 min-w-[84px] bg-[#737d80] px-5 text-[10px] font-bold tracking-widest text-white transition hover:bg-slate-600">EDIT</button>
                <button type="submit" class="inline-flex min-h-10 min-w-[88px] items-center justify-center bg-[#0b347b] px-5 text-[10px] font-bold tracking-widest text-white transition hover:bg-blue-900">NEXT</button>
            </div>
            </form>
        </section>
    </div>
</section>
@endsection
