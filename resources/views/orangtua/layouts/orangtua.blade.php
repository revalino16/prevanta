<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Prevanta')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

    @vite(['resources/css/app.css', 'resources/css/kader/layout.css'])

    @stack('styles')

</head>


<body>

<div class="app app-orangtua">

    {{-- SIDEBAR (Desktop >= 1025px) --}}
    <aside class="sidebar">

        <div class="brand">
            <div class="brand-main">
                <div class="brand-icon">
                    <img src="{{ asset('images/logo.png') }}" alt="Prevanta">
                </div>
                <div class="brand-text">
                    <div class="brand-name">Prevanta</div>
                    <div class="brand-tagline">Cegah Stunting, Wujudkan<br>Generasi Emas Indonesia</div>
                </div>
            </div>
        </div>

        <nav class="nav">

            <div class="nav-section-label">Menu Utama</div>
                <a
                    href="{{ route('orangtua.anakku') }}"
                    class="nav-item {{ request()->routeIs('orangtua.anakku') ? 'active' : '' }}"
                >
                    <i class="fa-solid fa-face-smile nav-icon"></i>
                    <span>Anakku</span>
                </a>

                <a
                    href="{{ route('orangtua.riwayat') }}"
                    class="nav-item {{ request()->routeIs('orangtua.riwayat') ? 'active' : '' }}"
                >
                    <i class="fa-solid fa-file-medical nav-icon"></i>
                    <span>Riwayat Pengukuran</span>
                </a>

                <a
                    href="{{ route('orangtua.edukasi') }}"
                    class="nav-item {{ request()->routeIs('orangtua.edukasi*') ? 'active' : '' }}"
                >
                    <i class="fa-solid fa-book-open-reader nav-icon"></i>
                    <span>Edukasi</span>
                </a>

                <a
                    href="{{ route('orangtua.profil.edit') }}"
                    class="nav-item {{ request()->routeIs('orangtua.profil*') ? 'active' : '' }}"
                >
                    <i class="fa-solid fa-user nav-icon"></i>
                    <span>Profil</span>
                </a>

        </nav>

        <div class="sidebar-bottom">

            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="logout-btn">
                    <i class="fa-solid fa-right-from-bracket nav-icon"></i>
                    <span>Keluar Akun</span>
                </button>
            </form>

        </div>

    </aside>


    {{-- MAIN --}}
    <div class="main">

        {{-- TOPBAR --}}
        <header class="topbar">

            <div class="topbar-left">
                <span class="topbar-posyandu">
                    <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                    <span class="topbar-posyandu-text">Posyandu Jambu 77 - Desa Rowo Indah</span>
                </span>
            </div>

            <div class="topbar-right">

                <div class="topbar-meta">
                    <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                    <span id="today-label"></span>
                </div>

                @auth
                    @php
                        $authUser = Auth::user();
                        $fotoProfilUrl = $authUser->orangTua?->foto_profil_url;
                    @endphp
                    <a
                        href="{{ route('orangtua.profil.edit') }}"
                        class="topbar-user {{ request()->routeIs('orangtua.profil*') ? 'is-active' : '' }}"
                        title="Profil & Pengaturan Akun"
                    >
                        <div class="user-avatar">
                            @if ($fotoProfilUrl)
                                <img src="{{ $fotoProfilUrl }}" alt="Foto profil {{ $authUser->nama }}">
                            @else
                                {{ strtoupper(substr($authUser->nama, 0, 1)) }}
                            @endif
                        </div>
                        <div class="user-info">
                            <span class="user-name">{{ $authUser->nama }}</span>
                            <span class="user-role">{{ $authUser->role === 'orang_tua' ? 'Orang Tua' : ucfirst($authUser->role) }}</span>
                        </div>
                    </a>

                    <form action="{{ route('logout') }}" method="POST" class="topbar-logout-mobile-form">
                        @csrf
                        <button
                            type="submit"
                            class="topbar-logout-mobile"
                            title="Keluar Akun"
                            aria-label="Keluar Akun"
                        >
                            <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                        </button>
                    </form>
                @endauth

            </div>

        </header>


        @yield('content')

    </div>

    {{-- BOTTOM NAVIGATION BAR (Mobile & Tablet <= 1024px) --}}
    <nav class="ot-bottom-nav" aria-label="Navigasi utama Orang Tua">
        <a
            href="{{ route('orangtua.anakku') }}"
            class="ot-bottom-nav-item {{ request()->routeIs('orangtua.anakku', 'orangtua.balita.kms') ? 'active' : '' }}"
            aria-current="{{ request()->routeIs('orangtua.anakku', 'orangtua.balita.kms') ? 'page' : 'false' }}"
        >
            <i class="fa-solid fa-face-smile" aria-hidden="true"></i>
            <span>Anakku</span>
        </a>

        <a
            href="{{ route('orangtua.riwayat') }}"
            class="ot-bottom-nav-item {{ request()->routeIs('orangtua.riwayat') ? 'active' : '' }}"
            aria-current="{{ request()->routeIs('orangtua.riwayat') ? 'page' : 'false' }}"
        >
            <i class="fa-solid fa-file-medical" aria-hidden="true"></i>
            <span>Riwayat</span>
        </a>

        <a
            href="{{ route('orangtua.edukasi') }}"
            class="ot-bottom-nav-item {{ request()->routeIs('orangtua.edukasi*') ? 'active' : '' }}"
            aria-current="{{ request()->routeIs('orangtua.edukasi*') ? 'page' : 'false' }}"
        >
            <i class="fa-solid fa-book-open-reader" aria-hidden="true"></i>
            <span>Edukasi</span>
        </a>

        <a
            href="{{ route('orangtua.profil.edit') }}"
            class="ot-bottom-nav-item {{ request()->routeIs('orangtua.profil*') ? 'active' : '' }}"
            aria-current="{{ request()->routeIs('orangtua.profil*') ? 'page' : 'false' }}"
        >
            <i class="fa-solid fa-user" aria-hidden="true"></i>
            <span>Profil</span>
        </a>
    </nav>

</div>


<script>

    const todayLabel = document.getElementById('today-label');

    if (todayLabel) {

        const today = new Date();

        todayLabel.textContent = today.toLocaleDateString('id-ID', {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric'
        });

    }

</script>

@stack('scripts')

</body>


</html>
