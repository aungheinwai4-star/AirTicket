<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="{{ request()->routeIs('home') ? 'hide-scrollbar' : '' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Home') - {{ config('app.name', 'Access Management') }}</title>
    <script>
        (function () {
            const dark = localStorage.getItem('theme') === 'dark';
            document.documentElement.dataset.theme = dark ? 'dark' : 'light';
            document.documentElement.classList.toggle('dark', dark);
        }());
    </script>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="icon" type="image/png" href="{{ asset('rbac-logo.png') }}?v=1">
</head>
<body class="min-h-screen bg-white font-sans text-slate-900 antialiased">
    <div class="flex min-h-screen flex-col">
        @php
            $bookingProgressStep = match (true) {
                request()->routeIs('home') && request()->query->has('from') => 1,
                request()->routeIs('flights.passenger-details') => 2,
                request()->routeIs('flights.seats') => 3,
                request()->routeIs('flights.add-ons') => 4,
                request()->routeIs('flights.booking-review') => 5,
                request()->routeIs('payment.select') => 6,
                request()->routeIs('payment.success', 'payment.confirmation') => 7,
                default => null,
            };
        @endphp
        <header class="sticky top-0 z-30 border-b border-slate-100 bg-white">
            <nav
                x-data="{
                    mobileOpen: false,
                    profileOpen: false,
                    activeNav: @js(request()->routeIs('home') ? (request()->query->has('from') ? 'search' : 'home') : (request()->routeIs('flights.passenger-details', 'flights.seats') ? 'search' : '')),
                    setActiveFromHash() {
                        const targets = { '#flights': 'search', '#flight-search': 'search', '#benefits': 'about', '#footer': 'contact' };
                        if (targets[window.location.hash]) this.activeNav = targets[window.location.hash];
                    }
                }"
                x-init="setActiveFromHash()"
                @hashchange.window="setActiveFromHash()"
                class="mx-auto flex h-[76px] items-center {{ request()->routeIs('home') ? 'w-[90%] max-w-[1344px]' : 'max-w-[1344px] px-6 lg:px-10' }}"
                aria-label="Main navigation"
            >
                <a href="{{ route('home') }}" @click="activeNav = 'home'" class="inline-flex items-center">
                    <img
                        src="{{ asset('images/airnova-brand-logo.png') }}"
                        alt="AIRNOVA Airlines - Fly Beyond Borders"
                        class="h-[64px] w-auto max-w-[160px] object-contain"
                        style="height: 64px; width: auto; max-width: 160px; object-fit: contain;"
                    >
                </a>

                @if (request()->routeIs('home'))
                    <div class="hidden flex-1 flex-nowrap items-center justify-center gap-8 lg:flex">
                        @if (! ($flightSearch ?? null))
                            <a href="{{ route('home') }}" @click="activeNav = 'home'" :class="activeNav === 'home' ? 'text-[#176ae4]' : 'text-[#334155]'" class="whitespace-nowrap text-[15px] font-semibold transition-colors">Home</a>
                        @endif
                        @if (! ($flightSearch ?? null))
                            <a href="{{ route('home') }}#flights" @click="activeNav = 'search'" :class="activeNav === 'search' ? 'text-[#176ae4]' : 'text-[#334155]'" class="whitespace-nowrap text-[15px] font-semibold transition-colors">Destinations</a>
                            <a href="{{ route('home') }}#benefits" @click="activeNav = 'about'" :class="activeNav === 'about' ? 'text-[#176ae4]' : 'text-[#334155]'" class="whitespace-nowrap text-[15px] font-semibold transition-colors">About Us</a>
                            <a href="{{ route('home') }}#footer" @click="activeNav = 'contact'" :class="activeNav === 'contact' ? 'text-[#176ae4]' : 'text-[#334155]'" class="whitespace-nowrap text-[15px] font-semibold transition-colors">Contact</a>
                        @endif
                    </div>
                @endif

                <div class="ml-auto hidden items-center gap-4 lg:flex">
                    @guest
                        <a href="{{ route('login') }}" class="inline-flex h-9 items-center justify-center rounded-xl border border-blue-100 bg-white px-5 text-sm font-bold tracking-wide text-[#176ae4] shadow-[0_4px_14px_rgba(15,23,42,0.06)] transition-all duration-200 hover:-translate-y-0.5 hover:border-blue-200 hover:bg-blue-50 hover:shadow-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">Login</a>
                        <a href="{{ route('register') }}" class="inline-flex h-9 items-center justify-center rounded-xl bg-gradient-to-r from-blue-600 to-blue-700 px-5 text-sm font-bold tracking-wide text-white shadow-[0_8px_18px_rgba(23,106,228,0.25)] transition-all duration-200 hover:-translate-y-0.5 hover:from-blue-700 hover:to-blue-800 hover:shadow-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">Register</a>
                    @else
                        <div class="relative" @click.outside="profileOpen = false">
                            <button type="button" @click="profileOpen = !profileOpen" class="inline-flex items-center gap-2 rounded-lg px-2 py-1.5 text-sm font-semibold text-slate-700">
                                {{ auth()->user()->name ?: auth()->user()->email }}
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                            </button>
                            <div x-cloak x-show="profileOpen" class="absolute right-0 mt-2 w-56 rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg">
                                <a href="{{ route('profile.edit') }}" class="menu-link">My profile</a>
                                <a href="{{ route('customer.bookings.index') }}" class="menu-link">My bookings</a>
                                @unless (auth()->user()->can('access-admin-dashboard'))
                                    <a href="{{ route('payment.refunds.index') }}" class="menu-link">My refunds</a>
                                @endunless
                                @can('access-admin-dashboard')
                                    <a href="{{ route('dashboard') }}" class="menu-link">Admin workspace</a>
                                @endcan
                                <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="menu-link w-full text-left">Sign out</button></form>
                            </div>
                        </div>
                    @endguest
                </div>

                @if (request()->routeIs('home') || auth()->guest())
                    <button type="button" class="ml-auto inline-flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 lg:hidden" @click="mobileOpen = !mobileOpen" aria-label="Open navigation">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div x-cloak x-show="mobileOpen" class="absolute left-0 right-0 top-[76px] border-b border-slate-200 bg-white px-6 py-4 shadow-lg lg:hidden">
                        <div class="flex flex-col gap-3">
                            @if (request()->routeIs('home'))
                                @if (! ($flightSearch ?? null))
                                    <a href="{{ route('home') }}" @click="activeNav = 'home'; mobileOpen = false" :class="activeNav === 'home' ? 'text-[#176ae4]' : 'text-slate-700'" class="font-semibold transition-colors">Home</a>
                                @endif
                                @if (! ($flightSearch ?? null))
                                    <a href="{{ route('home') }}#flights" @click="activeNav = 'search'; mobileOpen = false" :class="activeNav === 'search' ? 'text-[#176ae4]' : 'text-slate-700'" class="font-semibold transition-colors">Destinations</a>
                                    <a href="{{ route('home') }}#benefits" @click="activeNav = 'about'; mobileOpen = false" :class="activeNav === 'about' ? 'text-[#176ae4]' : 'text-slate-700'" class="font-semibold transition-colors">About Us</a>
                                    <a href="{{ route('home') }}#footer" @click="activeNav = 'contact'; mobileOpen = false" :class="activeNav === 'contact' ? 'text-[#176ae4]' : 'text-slate-700'" class="font-semibold transition-colors">Contact</a>
                                @endif
                            @endif
                            @guest
                                <div class="mt-2 grid grid-cols-2 gap-3">
                                    <a href="{{ route('login') }}" class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-blue-100 bg-white px-4 py-2 text-sm font-bold tracking-wide text-[#176ae4] shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-blue-200 hover:bg-blue-50 hover:shadow-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">Login</a>
                                    <a href="{{ route('register') }}" class="inline-flex min-h-10 w-full items-center justify-center rounded-xl bg-gradient-to-r from-blue-600 to-blue-700 px-3 py-1.5 text-sm font-bold tracking-wide text-white shadow-[0_6px_14px_rgba(23,106,228,0.22)] transition-all duration-200 hover:-translate-y-0.5 hover:from-blue-700 hover:to-blue-800 hover:shadow-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">Register</a>
                                </div>
                            @endguest
                        </div>
                    </div>
                @endif
            </nav>
        </header>
        @if ($bookingProgressStep)
            @include('flights.partials.booking-progress', ['activeStep' => $bookingProgressStep])
        @endif

        <main class="flex-1">
            @if (session('success'))
                <div role="status" class="mx-auto mt-5 flex max-w-7xl items-start gap-3 px-4 sm:px-6 lg:px-8">
                    <p class="w-full rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</p>
                </div>
            @endif
            @if (session('status') === 'profile-updated')
                <div role="status" class="mx-auto mt-5 max-w-7xl px-4 sm:px-6 lg:px-8">
                    <p class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">Your profile was updated.</p>
                </div>
            @endif
            @yield('content')
        </main>

        <footer id="footer" class="h-[96px] border-t border-slate-200 bg-white">
            <div class="mx-auto grid h-full max-w-[1344px] grid-cols-1 items-center text-[15px] lg:grid-cols-3 {{ request()->routeIs('home') ? 'w-[90%]' : 'px-6 lg:px-10' }}">
                <p class="text-left text-[20px] font-extrabold text-[#0b4ab4]">AIRNOVA Airlines</p>
                <p class="text-center font-medium text-[#6b7a99]">&copy; {{ now()->year }} AIRNOVA Airlines Multi-Carrier Booking Platform. All rights reserved.</p>
                <p class="text-right font-bold text-[#536883]">support@airnova-airlines.com • +95 1 234 5678</p>
            </div>
        </footer>
    </div>
</body>
</html>
