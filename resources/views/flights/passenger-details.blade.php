@extends('layouts.public')

@section('title', 'Passenger Details')

@section('content')
@php
    $airports = [
        'RGN' => 'Yangon',
        'MDL' => 'Mandalay',
        'NPT' => 'Nay Pyi Taw',
        'BKK' => 'Bangkok',
        'SIN' => 'Singapore',
        'KUL' => 'Kuala Lumpur',
        'DPS' => 'Denpasar Bali',
        'PEN' => 'Penang',
        'CGK' => 'Jakarta',
        'MNL' => 'Manila',
        'HKT' => 'Phuket',
    ];
    $departureDate = \Illuminate\Support\Carbon::parse($flightSearch['depart_date']);
    $passengerQuery = array_merge($flightSearch, ['flight' => $flight['id']]);
    $passengerFormValues = array_fill(0, count($passengers), [
        'title' => '',
        'firstName' => '',
        'lastName' => '',
    ]);
@endphp

<section
    x-data="{
        showPassengerConfirmation: false,
        passengerDetails: @js($passengerFormValues),
        emailAddress: '',
        displayPassengerName(passenger, index) {
            const name = [passenger.title, passenger.firstName, passenger.lastName].filter(Boolean).join(' ');
            return name || 'Passenger ' + (index + 1);
        }
    }"
    @keydown.escape.window="showPassengerConfirmation = false"
    class="min-h-[calc(100vh-172px)] bg-[#f5f8fc] pb-12"
>
    <div class="mx-auto max-w-[1082px] px-4 pb-12 pt-8 sm:px-6 lg:px-0">
        <a href="{{ route('home', $flightSearch) }}#results" class="inline-flex items-center gap-2 text-sm font-medium text-[#1265d8] hover:underline">
            <span aria-hidden="true">‹</span> Back to flights
        </a>

        <header class="mt-7 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-semibold tracking-tight text-[#0b315f] sm:text-4xl">Passenger details</h1>
                <p class="mt-2 text-sm text-slate-500">Enter each passenger's details exactly as shown on their travel documents.</p>
            </div>
            <span class="rounded-full border border-blue-100 bg-blue-50 px-3 py-1.5 text-[11px] font-bold tracking-wider text-[#1265d8]">STEP 2 OF 5</span>
        </header>

        <div class="mt-5 space-y-5">
            @foreach ($passengers as $index => $passengerType)
                <article class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm shadow-slate-900/[0.02]">
                    <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                        <span class="flex h-11 w-11 items-center justify-center rounded-full bg-blue-50 text-[#0b4ab4]">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 21v-1.5a7 7 0 0 1 14 0V21"/></svg>
                        </span>
                        <h2 class="text-base font-bold text-[#0b4ab4]">Passenger {{ $index + 1 }} <span class="font-medium text-slate-700">- {{ $passengerType }}</span></h2>
                    </div>

                    <div class="space-y-7 p-5 sm:p-6">
                        <section x-data="{ noGivenName: false }">
                            <h3 class="text-sm font-bold text-slate-800">Personal details</h3>
                            <p class="mt-2 text-sm text-[#1265d8]">Tips on entering your name</p>
                            <div class="mt-5 grid gap-4 sm:grid-cols-3">
                                <label class="block text-xs font-medium text-slate-600">
                                    Title
                                    <select name="passengers[{{ $index }}][title]" x-model="passengerDetails[{{ $index }}].title" class="mt-1.5 block h-12 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-800 focus:border-blue-400 focus:ring-blue-400">
                                        <option value="">Title</option>
                                        <option>Mr</option>
                                        <option>Ms</option>
                                        <option>Mrs</option>
                                        <option>Miss</option>
                                        <option>Master</option>
                                        <option>Dr</option>
                                    </select>
                                </label>
                                <label class="block text-xs font-medium text-slate-600">
                                    First/Given name (as in passport)
                                    <input name="passengers[{{ $index }}][first_name]" type="text" autocomplete="given-name" x-model.trim="passengerDetails[{{ $index }}].firstName" :disabled="noGivenName" :required="!noGivenName" class="mt-1.5 block h-12 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-800 focus:border-blue-400 focus:ring-blue-400 disabled:opacity-50">
                                </label>
                                <label class="block text-xs font-medium text-slate-600">
                                    Last/Family name (as in passport)
                                    <input name="passengers[{{ $index }}][last_name]" type="text" autocomplete="family-name" x-model.trim="passengerDetails[{{ $index }}].lastName" required class="mt-1.5 block h-12 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-800 focus:border-blue-400 focus:ring-blue-400">
                                </label>
                            </div>
                            <label class="mt-3 inline-flex items-center gap-2 text-sm text-slate-600">
                                <input type="checkbox" @change="noGivenName = $event.target.checked" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                I do not have a first/given name in my passport
                            </label>
                            <div class="mt-5 grid gap-4 sm:grid-cols-3">
                                <label class="block text-xs font-medium text-slate-600">
                                    Date of birth
                                    <input name="passengers[{{ $index }}][date_of_birth]" type="date" required class="mt-1.5 block h-12 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-800 focus:border-blue-400 focus:ring-blue-400">
                                </label>
                                <fieldset class="text-xs font-medium text-slate-600">
                                    <legend>Gender</legend>
                                    <div class="mt-4 flex items-center gap-5">
                                        <label class="inline-flex items-center gap-2 text-sm font-normal text-slate-700"><input type="radio" name="passengers[{{ $index }}][gender]" value="male" required class="border-slate-300 text-blue-600 focus:ring-blue-500"> Male</label>
                                        <label class="inline-flex items-center gap-2 text-sm font-normal text-slate-700"><input type="radio" name="passengers[{{ $index }}][gender]" value="female" class="border-slate-300 text-blue-600 focus:ring-blue-500"> Female</label>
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
                                        <option value="MM">Myanmar</option>
                                        <option value="TH">Thailand</option>
                                        <option value="SG">Singapore</option>
                                        <option value="MY">Malaysia</option>
                                        <option value="OTHER">Other</option>
                                    </select>
                                </label>
                                <label class="block text-xs font-medium text-slate-600">
                                    Passport number
                                    <input name="passengers[{{ $index }}][passport_number]" type="text" autocomplete="off" class="mt-1.5 block h-12 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-800 focus:border-blue-400 focus:ring-blue-400">
                                </label>
                                <label class="block text-xs font-medium text-slate-600">
                                    Place of issue
                                    <input name="passengers[{{ $index }}][passport_issue_place]" type="text" class="mt-1.5 block h-12 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-800 focus:border-blue-400 focus:ring-blue-400">
                                </label>
                                <label class="block text-xs font-medium text-slate-600">
                                    Passport expiry date
                                    <input name="passengers[{{ $index }}][passport_expiry]" type="date" class="mt-1.5 block h-12 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-800 focus:border-blue-400 focus:ring-blue-400">
                                </label>
                            </div>
                        </section>

                    </div>
                </article>
            @endforeach

            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/[0.02] sm:p-6">
                <h2 class="text-base font-bold text-slate-900">Contact details <span class="text-slate-400" title="We use these details for booking updates.">ⓘ</span></h2>
                <label class="mt-5 block max-w-sm text-xs font-medium text-slate-600">
                    Email address
                    <input type="email" name="contact[email]" autocomplete="email" x-model.trim="emailAddress" class="mt-1.5 block h-12 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-blue-400 focus:ring-blue-400" placeholder="Email address">
                </label>
                <div class="mt-5">
                    <p class="text-sm font-semibold text-slate-800">Communication preferences:</p>
                    <label class="mt-3 inline-flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="contact[marketing]" value="1" checked class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        I want to receive the latest news and offers from AIRNOVA and partners.
                    </label>
                    <p class="mt-4 text-sm text-slate-600">Please review our <span class="font-medium text-[#1265d8]">Privacy Policy</span> to understand how we handle your data.</p>
                </div>

                <section x-data="{ noMobile: false }" class="mt-7">
                    <h3 class="text-base font-bold text-slate-900">Phone number</h3>
                    <label class="mt-3 inline-flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" @change="noMobile = $event.target.checked" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        I don't have a mobile number
                    </label>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <label class="block text-xs font-medium text-slate-600">
                            Country / Region
                            <select name="contact[country]" :disabled="noMobile" class="mt-1.5 block h-12 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-800 focus:border-blue-400 focus:ring-blue-400 disabled:opacity-50">
                                <option value="+95">Myanmar +95</option>
                                <option value="+66">Thailand +66</option>
                                <option value="+65">Singapore +65</option>
                                <option value="+60">Malaysia +60</option>
                            </select>
                        </label>
                        <label class="block text-xs font-medium text-slate-600">
                            Mobile number
                            <input name="contact[phone]" type="tel" autocomplete="tel" placeholder="+95" :disabled="noMobile" class="mt-1.5 block h-12 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-blue-400 focus:ring-blue-400 disabled:opacity-50">
                        </label>
                    </div>
                    <fieldset class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-slate-700">
                        <legend class="sr-only">Flight update delivery method</legend>
                        <span>Send me flight updates via:</span>
                        <label class="inline-flex items-center gap-2"><input type="radio" name="contact[updates]" value="sms" checked class="border-slate-300 text-blue-600 focus:ring-blue-500"> Text Messages</label>
                        <label class="inline-flex items-center gap-2"><input type="radio" name="contact[updates]" value="whatsapp" class="border-slate-300 text-blue-600 focus:ring-blue-500"> WhatsApp <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span></label>
                    </fieldset>
                </section>
            </section>

            <div class="text-right">
                <p class="mb-3 text-xs text-slate-500">Demo only: passenger details are not saved.</p>
                <a href="{{ route('flights.seats', $passengerQuery) }}" @click.prevent="showPassengerConfirmation = true" class="inline-flex min-h-12 items-center justify-center rounded-lg bg-[#1265d8] px-7 text-xs font-extrabold tracking-widest text-white shadow-lg shadow-blue-900/10 transition hover:bg-blue-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                    NEXT: SEAT SELECTION
                </a>
            </div>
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
                    <strong class="break-all font-bold text-slate-900" x-text="emailAddress || 'Not provided'"></strong>
                </div>
            </div>

            <p class="mt-5 bg-slate-100 px-4 py-4 text-xs font-medium text-[#0b347b]">Please review the passenger details before continuing to seat selection.</p>

            <div class="mt-5 flex justify-end gap-1">
                <button type="button" @click="showPassengerConfirmation = false" class="min-h-10 min-w-[84px] bg-[#737d80] px-5 text-[10px] font-bold tracking-widest text-white transition hover:bg-slate-600">EDIT</button>
                <a href="{{ route('flights.seats', $passengerQuery) }}" class="inline-flex min-h-10 min-w-[88px] items-center justify-center bg-[#0b347b] px-5 text-[10px] font-bold tracking-widest text-white transition hover:bg-blue-900">NEXT</a>
            </div>
        </section>
    </div>
</section>
@endsection
