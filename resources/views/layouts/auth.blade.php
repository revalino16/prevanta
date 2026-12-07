<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Prevanta Posyandu Jambu 77')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css'])

    <style>
        body {
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
        }

        .auth-canvas {
            background: linear-gradient(180deg, #fbf4f6 0%, #f5e6eb 100%);
        }

        .auth-dot-pattern {
            background-image: radial-gradient(rgba(155, 44, 69, 0.2) 1.5px, transparent 1.5px);
            background-size: 10px 10px;
        }

        .auth-float-card {
            box-shadow:
                0 22px 48px -16px rgba(122, 33, 55, 0.3),
                0 8px 20px -8px rgba(122, 33, 55, 0.16),
                0 0 0 1px rgba(255, 255, 255, 0.85);
        }

        @media (min-width: 1024px) {
            .auth-canvas {
                background: #f7f0f2;
            }

            .auth-float-card {
                box-shadow: none;
            }
        }

        .wave-divider {
            position: absolute;
            top: 0;
            right: -1px;
            bottom: 0;
            width: 80px;
        }

        .input-field {
            width: 100%;
            padding: 0.75rem 0.9rem 0.75rem 2.8rem;
            background: rgba(255, 255, 255, 0.12);
            border: 1.5px solid rgba(255, 255, 255, 0.25);
            border-radius: 14px;
            color: #fff;
            font-size: 1rem;
            outline: none;
            transition: border-color 0.2s, background 0.2s;
        }

        .input-field::placeholder {
            color: rgba(255, 255, 255, 0.5);
        }

        .input-field:focus {
            border-color: rgba(255, 255, 255, 0.75);
            background: rgba(255, 255, 255, 0.18);
        }

        .input-field.error {
            border-color: #fca5a5;
            background: rgba(252, 165, 165, 0.1);
        }

        .select-field {
            width: 100%;
            padding: 0.75rem 2.5rem 0.75rem 0.9rem;
            background: rgba(255, 255, 255, 0.12);
            border: 1.5px solid rgba(255, 255, 255, 0.25);
            border-radius: 14px;
            color: #fff;
            font-size: 1rem;
            outline: none;
            appearance: none;
            cursor: pointer;
            transition: border-color 0.2s, background 0.2s;
        }

        .select-field option {
            background: #8c2540;
            color: #fff;
        }

        .select-field:focus {
            border-color: rgba(255, 255, 255, 0.75);
            background: rgba(255, 255, 255, 0.18);
        }

        .select-field.error {
            border-color: #fca5a5;
            background: rgba(252, 165, 165, 0.1);
        }

        .otp-box {
            width: 100%;
            height: 3.15rem;
            text-align: center;
            font-size: 1.25rem;
            font-weight: 800;
            color: #fff;
            background: rgba(255, 255, 255, 0.14);
            border: 1.5px solid rgba(255, 255, 255, 0.28);
            border-radius: 14px;
            outline: none;
            transition: border-color 0.2s, background 0.2s, transform 0.15s;
        }

        .otp-box:focus {
            border-color: rgba(255, 255, 255, 0.85);
            background: rgba(255, 255, 255, 0.22);
            transform: translateY(-1px);
        }

        .otp-box.error {
            border-color: #fca5a5;
            background: rgba(252, 165, 165, 0.12);
        }

        .label {
            display: block;
            font-size: 0.82rem;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.88);
            margin-bottom: 0.4rem;
        }

        .error-msg {
            font-size: 0.72rem;
            color: #fca5a5;
            margin-top: 0.3rem;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .alert-box {
            background: rgba(252, 165, 165, 0.15);
            border: 1px solid rgba(252, 165, 165, 0.4);
            border-radius: 14px;
            padding: 0.85rem 1rem;
        }

        @media (min-width: 640px) {
            .otp-box {
                height: 3.5rem;
                font-size: 1.4rem;
            }
        }

        @media (min-width: 1024px) {
            .input-field,
            .select-field {
                font-size: 0.9rem;
            }
        }
    </style>

    @stack('styles')
</head>
<body class="min-h-dvh auth-canvas relative flex flex-col lg:flex-row lg:items-stretch overflow-x-clip">

    <!-- Ambient Mobile/Tablet Blobs & Dots (Hidden on Desktop >= 1024px) -->
    <div class="pointer-events-none fixed -top-16 -left-16 w-64 h-64 rounded-full bg-[#f4ceda]/60 blur-2xl lg:hidden" aria-hidden="true"></div>
    <div class="pointer-events-none fixed top-1/3 -right-20 w-64 h-64 rounded-full bg-[#f7dce5]/70 blur-2xl lg:hidden" aria-hidden="true"></div>
    <div class="pointer-events-none fixed -bottom-20 -left-12 w-72 h-72 rounded-full bg-[#f0c2d2]/50 blur-2xl lg:hidden" aria-hidden="true"></div>
    <div class="pointer-events-none fixed top-20 left-5 w-11 h-11 auth-dot-pattern opacity-60 lg:hidden" aria-hidden="true"></div>
    <div class="pointer-events-none fixed bottom-6 right-5 w-11 h-11 auth-dot-pattern opacity-60 lg:hidden" aria-hidden="true"></div>

    <!-- ======== DESKTOP LEFT PANEL: Illustration (100% Original >= 1024px) ======== -->
    <div class="hidden lg:flex lg:w-[45%] xl:w-[42%] relative bg-[#fdf0f3] items-center justify-center p-10 lg:pr-24 overflow-hidden">
        <!-- Decorative blobs -->
        <div class="absolute top-0 left-0 w-72 h-72 bg-rose-200/40 rounded-full blur-3xl -translate-x-1/2 -translate-y-1/2"></div>
        <div class="absolute bottom-0 right-0 w-80 h-80 bg-pink-200/30 rounded-full blur-3xl translate-x-1/4 translate-y-1/4"></div>

        <div class="relative z-10 text-center">
            <div class="w-64 xl:w-80 mx-auto mb-8">
                <img src="{{ asset('images/logoorangtua.png') }}"
                     alt="Ilustrasi Keluarga Prevanta"
                     class="w-full h-auto drop-shadow-xl">
            </div>
            <h2 class="text-2xl xl:text-3xl font-black text-[#7a2137] leading-tight">
                @yield('side_title')
            </h2>
            <p class="text-sm text-[#9b2c45]/70 mt-3 leading-relaxed max-w-xs mx-auto">
                @yield('side_subtitle')
            </p>
            <div class="flex justify-center gap-3 mt-6" aria-hidden="true">
                <span class="text-rose-300 text-lg">&hearts;</span>
                <span class="text-rose-400 text-xl">&hearts;</span>
                <span class="text-rose-300 text-lg">&hearts;</span>
            </div>
        </div>

        <!-- Wave divider -->
        <svg class="wave-divider" viewBox="0 0 80 800" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none" aria-hidden="true">
            <path d="M80,0 C40,100 10,200 50,400 C90,600 20,700 80,800 L80,800 L80,0 Z" fill="#9b2c45"/>
        </svg>
    </div>

    <!-- ======== MOBILE/TABLET TOP BAR (< 1024px, Functional Links Only) ======== -->
    <div class="relative z-10 flex items-center justify-between gap-3 px-4 sm:px-7 pt-4 pb-1 lg:hidden">
        <a href="{{ url('/') }}" class="inline-flex items-center gap-2 min-h-[44px] text-[#8c2540] hover:opacity-85 transition" aria-label="Beranda Prevanta">
            <img src="{{ asset('images/logo.png') }}" alt="Prevanta" class="w-8 h-8 object-contain">
            <span class="text-sm sm:text-base font-extrabold tracking-tight text-[#8c2540]">Prevanta</span>
        </a>
        @yield('mobile_back_link')
    </div>

    <!-- ======== FORM WRAPPER (Floating Card on Mobile/Tablet, Full Right Panel on Desktop) ======== -->
    <div class="relative z-10 flex-1 w-full lg:w-[55%] xl:w-[58%] lg:bg-gradient-to-br lg:from-[#9b2c45] lg:via-[#8c2540] lg:to-[#7a2137] flex items-center justify-center px-3.5 sm:px-6 pt-2 pb-8 lg:p-14 xl:p-16 lg:min-h-screen">
        <div class="auth-float-card w-full @yield('card_max_width', 'max-w-md') rounded-[24px] sm:rounded-[26px] lg:rounded-none overflow-hidden lg:overflow-visible bg-white lg:bg-transparent">

            <!-- Mobile/Tablet Top Blush Hero + Illustration + Horizontal Wave (< 1024px) -->
            <div class="relative bg-[#fdf0f3] px-5 sm:px-7 pt-5 pb-9 text-center overflow-hidden lg:hidden">
                <div class="pointer-events-none absolute -top-8 -right-8 w-28 h-28 rounded-full bg-rose-200/45 blur-xl" aria-hidden="true"></div>
                <div class="pointer-events-none absolute -bottom-6 -left-6 w-24 h-24 rounded-full bg-pink-200/40 blur-xl" aria-hidden="true"></div>

                <div class="relative z-10 flex flex-col items-center">
                    <div class="w-24 h-24 sm:w-28 sm:h-28 mb-2 flex items-center justify-center">
                        <img src="{{ asset('images/logoorangtua.png') }}"
                             alt="Ilustrasi Keluarga Prevanta"
                             class="w-full h-full object-contain drop-shadow-md">
                    </div>
                    <h2 class="text-[15px] sm:text-[17px] font-extrabold text-[#7a2137] leading-snug">
                        @yield('mobile_hero_title')
                    </h2>
                    <p class="text-[11.5px] sm:text-xs text-[#9b2c45]/75 mt-1 leading-relaxed max-w-[280px]">
                        @yield('mobile_hero_subtitle')
                    </p>
                </div>

                <!-- Smooth Horizontal Wave into Maroon -->
                <svg class="absolute bottom-0 left-0 w-full h-6 sm:h-7 text-[#9b2c45]" viewBox="0 0 420 30" preserveAspectRatio="none" aria-hidden="true">
                    <path d="M0,18 C110,34 265,0 420,18 L420,30 L0,30 Z" fill="currentColor" />
                </svg>
            </div>

            <!-- Maroon Form Body -->
            <div class="bg-gradient-to-br from-[#9b2c45] via-[#8c2540] to-[#7a2137] lg:bg-none px-5 sm:px-7 pt-5 pb-7 lg:p-0">
                @yield('content')
            </div>

        </div>
    </div>

    @stack('scripts')
</body>
</html>
