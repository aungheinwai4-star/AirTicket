@php
    $isAuthPage = request()->routeIs(
        'login',
        'register',
        'password.*',
        'register.otp',
        'register.otp.*',
        'verification.*',
        'twofactor.*'
    );
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Workspace') }} - Account</title>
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
    @if ($isAuthPage)
        <style>
            html body.login-page {
                min-height: 100vh;
                margin: 0;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 28px;
                background: #ffffff;
                font-family: Figtree, ui-sans-serif, system-ui, sans-serif;
            }

            .login-scene {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                width: min(100%, 980px);
                height: min(92vh, 820px);
                min-height: 620px;
                overflow: hidden;
                border: 1px solid rgba(255, 255, 255, .84);
                border-radius: 30px;
                background: rgba(224, 240, 255, .84);
                box-shadow: 0 24px 70px rgba(0, 70, 145, .22);
                -webkit-backdrop-filter: blur(14px);
                backdrop-filter: blur(14px);
            }

            .login-art-panel {
                min-width: 0;
                position: relative;
                display: flex;
                align-items: center;
                justify-content: center;
                overflow: hidden;
                background: linear-gradient(145deg, rgba(164, 220, 255, .58), rgba(221, 241, 255, .55));
            }

            .login-art {
                display: block;
                width: 100%;
                height: 100%;
                object-fit: cover;
                object-position: center;
            }

            .login-brand-logo {
                display: block;
                width: 160px;
                max-width: 42vw;
                height: auto;
                filter: drop-shadow(0 5px 10px rgba(27, 89, 160, .12));
            }

            .login-brand-link {
                position: absolute;
                z-index: 3;
                top: 16px;
                left: 16px;
            }

            .login-form-panel {
                min-width: 0;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: clamp(26px, 4vw, 58px);
                background: rgba(238, 247, 255, .56);
                overflow-y: auto;
                overscroll-behavior: contain;
            }

            .login-form-content {
                width: 100%;
                max-width: 450px;
                color: #0c2e67;
                margin-block: auto;
                margin-inline: auto;
            }

            .login-form-content > div:first-child {
                margin-bottom: 24px;
            }

            .login-form-content > div:first-child p:first-child {
                display: none;
            }

            .login-form-content > div:first-child h1 {
                margin-top: 0;
                color: #0b2f6d;
                font-size: clamp(26px, 2.25vw, 34px);
                font-weight: 750;
                line-height: 1.2;
                white-space: nowrap;
            }

            .login-form-content > div:first-child p:last-child {
                margin-top: 10px;
                color: #4a6792;
                font-size: 17px;
            }

            .login-form-content .field-label {
                color: #10366f;
                font-size: 15px;
                font-weight: 650;
            }

            .login-form-content .login-input-wrap {
                position: relative;
                margin-top: 6px;
            }

            .login-form-content .login-field-icon {
                position: absolute;
                z-index: 1;
                top: 50%;
                left: 14px;
                width: 21px;
                height: 21px;
                transform: translateY(-50%);
                color: #5c78a7;
                pointer-events: none;
            }

            .login-form-content .login-input-control {
                min-height: 50px;
                border: 1px solid #9cc5fa;
                border-radius: 15px;
                background: rgba(255, 255, 255, .44);
                box-shadow: none;
                color: #193968;
                font-size: 15px;
            }

            .login-form-content .login-input-with-icon {
                padding-left: 48px;
            }

            .login-form-content .login-input-control:focus {
                border-color: #2988f5;
                box-shadow: 0 0 0 4px rgba(41, 136, 245, .12);
            }

            .login-form-content input[type="text"]:not([id="remember_me"]),
            .login-form-content input[type="email"],
            .login-form-content input[type="password"] {
                min-height: 50px;
                border: 1px solid #9cc5fa;
                border-radius: 15px;
                background: rgba(255, 255, 255, .44);
                box-shadow: none;
                color: #193968;
                font-size: 15px;
            }

            .login-form-content input[type="text"]:focus,
            .login-form-content input[type="email"]:focus,
            .login-form-content input[type="password"]:focus {
                border-color: #2988f5;
                box-shadow: 0 0 0 4px rgba(41, 136, 245, .12);
            }

            .login-form-content .login-password-toggle {
                position: absolute;
                z-index: 2;
                top: 50%;
                right: 12px;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 4px;
                transform: translateY(-50%);
                color: #5c78a7;
            }

            .login-form-content .login-remember {
                color: #526d96;
            }

            .login-form-content .login-submit {
                display: grid;
                grid-template-columns: 1fr auto 1fr;
                min-height: 54px;
                border: 0;
                border-radius: 18px;
                background: linear-gradient(100deg, #075edc, #04a9ef);
                box-shadow: 0 8px 18px rgba(0, 104, 221, .24);
                font-size: 17px;
                font-weight: 750;
            }

            .login-form-content .login-submit:hover {
                background: linear-gradient(100deg, #064fbd, #0797dc);
            }

            .login-form-content .login-submit svg:last-child {
                justify-self: end;
            }

            .login-form-content .login-divider {
                display: flex;
                align-items: center;
                gap: 12px;
                margin: 18px 0 14px;
                color: #526d96;
                font-size: 12px;
                font-weight: 600;
            }

            .login-form-content .login-divider::before,
            .login-form-content .login-divider::after {
                height: 1px;
                flex: 1;
                background: #b9d6f8;
                content: "";
            }

            .login-form-content .login-social {
                min-height: 48px;
                border-color: #c2dcfb;
                border-radius: 999px;
                background: rgba(255, 255, 255, .42);
                color: #15386d;
                box-shadow: none;
            }

            .login-form-content .login-social:hover {
                background: rgba(255, 255, 255, .8);
            }

            .login-form-content .login-register {
                margin-top: 20px;
                padding-top: 0;
                border: 0;
                color: #526d96;
            }

            .login-form-content .login-link {
                color: #086be6;
            }

            @media (max-width: 900px) {
                html body.login-page {
                    align-items: flex-start;
                    padding: 18px;
                }

                .login-scene {
                    width: min(100%, 620px);
                    height: auto;
                    min-height: 0;
                    margin: auto;
                    grid-template-columns: minmax(0, 1fr);
                    border-radius: 26px;
                }

                .login-art-panel {
                    height: clamp(280px, 72vw, 520px);
                    aspect-ratio: auto;
                }

                .login-art {
                    object-fit: cover;
                    object-position: center;
                }

                .login-brand-logo {
                    width: 130px;
                }

                .login-brand-link {
                    top: 12px;
                    left: 12px;
                }

                .login-form-panel {
                    padding: 28px clamp(22px, 6vw, 44px) 32px;
                }

                .login-form-content > div:first-child h1 {
                    font-size: 36px;
                }
            }

            @media (max-width: 560px) {
                html body.login-page {
                    padding: 10px;
                }

                .login-scene {
                    border-radius: 22px;
                }

                .login-form-panel {
                    padding: 24px 18px 28px;
                }
            }
        </style>
    @endif
</head>
<body class="{{ $isAuthPage ? 'login-page' : 'min-h-screen bg-slate-50 font-sans text-slate-900 antialiased' }}">
    @unless ($isAuthPage)
        <button type="button" class="icon-button fixed right-4 top-4 z-50 bg-white shadow-sm"
            x-data="{ dark: document.documentElement.dataset.theme === 'dark' }"
            @click="dark = !dark; document.documentElement.dataset.theme = dark ? 'dark' : 'light'; document.documentElement.classList.toggle('dark', dark); localStorage.setItem('theme', dark ? 'dark' : 'light')"
            :aria-label="dark ? 'Switch to light theme' : 'Switch to dark theme'">
            <x-icon name="sun" class="h-5 w-5" x-show="dark" />
            <x-icon name="moon" class="h-5 w-5" x-show="!dark" />
        </button>
    @endunless
    @if ($isAuthPage)
        <main class="login-scene">
            <section class="login-art-panel" aria-label="AirNova travel">
                <img
                    src="{{ asset('images/auth panel.jpg') }}"
                    alt="AirNova - Fly Beyond Borders. Fly Beyond Limits. Book, travel, explore."
                    class="login-art"
                >
                <a href="{{ route('home') }}" class="login-brand-link" aria-label="Go to AirNova home">
                    <img
                        src="{{ asset('images/airnova-brand-logo-login.png') }}"
                        alt="AirNova"
                        class="login-brand-logo"
                    >
                </a>
            </section>
            <section class="login-form-panel" aria-label="Sign in">
                <div class="login-form-content">
                    {{ $slot }}
                </div>
            </section>
        </main>
    @else
        <main class="grid min-h-screen lg:grid-cols-[minmax(0,1fr)_minmax(24rem,0.82fr)]">
            <section class="relative hidden overflow-hidden bg-slate-950 p-10 text-white lg:flex lg:flex-col lg:justify-between xl:p-14">
                <div class="absolute -right-36 -top-32 h-[28rem] w-[28rem] rounded-full border border-white/[0.06]"></div>
                <div class="absolute -right-20 -top-16 h-[22rem] w-[22rem] rounded-full border border-white/[0.08]"></div>
                <a href="{{ route('home') }}" class="relative z-10 inline-flex w-fit items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-500">
                        <x-icon name="layers" class="h-5 w-5" />
                    </span>
                    <span class="text-sm font-semibold tracking-wide">{{ config('app.name', 'Workspace') }}</span>
                </a>
                <div class="relative z-10 max-w-xl">
                    <p class="mb-4 text-xs font-semibold uppercase tracking-[0.2em] text-indigo-300">Administration</p>
                    <h1 class="text-4xl font-semibold leading-tight tracking-tight xl:text-5xl">Everything in order.<br>Room to move faster.</h1>
                    <p class="mt-5 max-w-md text-base leading-7 text-slate-400">A clear, focused workspace for managing access and keeping your team moving.</p>
                </div>
                <p class="relative z-10 text-xs text-slate-500">Secure access to your workspace</p>
            </section>
            <section class="flex min-h-screen flex-col items-center justify-center px-5 py-10 sm:px-8">
                <a href="{{ route('home') }}" class="mb-8 inline-flex items-center gap-2.5 lg:hidden">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-white">
                        <x-icon name="layers" class="h-[18px] w-[18px]" />
                    </span>
                    <span class="text-sm font-semibold">{{ config('app.name', 'Workspace') }}</span>
                </a>
                <div class="w-full max-w-[25rem]">
                    {{ $slot }}
                </div>
                <p class="mt-8 text-center text-xs text-slate-400">Protected access - {{ config('app.name', 'Workspace') }}</p>
            </section>
        </main>
    @endif
    @if (config('services.recaptcha.site_key'))
        <script src="https://www.google.com/recaptcha/api.js?render={{ config('services.recaptcha.site_key') }}"></script>
        <script>
            document.addEventListener('submit', async function (event) {
                const form = event.target.closest('form[data-recaptcha-action]');
                if (!form) return;

                event.preventDefault();
                const button = form.querySelector('[type="submit"]');
                if (button) {
                    button.disabled = true;
                    button.setAttribute('aria-busy', 'true');
                }

                try {
                    const token = await grecaptcha.execute('{{ config('services.recaptcha.site_key') }}', {
                        action: form.dataset.recaptchaAction
                    });
                    const input = form.querySelector('[name="recaptcha_token"]');
                    if (input) input.value = token;
                    form.submit();
                } catch (error) {
                    if (button) {
                        button.disabled = false;
                        button.removeAttribute('aria-busy');
                    }
                    alert('Security verification could not start. Please try again.');
                }
            }, true);
        </script>
    @endif
</body>
</html>
