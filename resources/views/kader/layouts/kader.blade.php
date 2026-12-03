<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Prevanta')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

    @vite('resources/css/kader/layout.css')

    @stack('styles')

</head>


<body>

<div class="app">

    {{-- SIDEBAR --}}
    <aside class="sidebar">

        <div class="brand">
            <div class="brand-icon">
                <img src="{{ asset('images/logo.png') }}" alt="Prevanta">
            </div>
            <div class="brand-text">
                <div class="brand-name">Prevanta</div>
                <div class="brand-tagline">Cegah Stunting, Wujudkan<br>Generasi Emas Indonesia</div>
            </div>
        </div>

        <nav class="nav">

            <div class="nav-section-label">Menu Utama</div>

            @if(Auth::user()->role === 'bidan')
                <a
                    href="{{ route('bidan.dashboard') }}"
                    class="nav-item {{ request()->routeIs('bidan.dashboard') ? 'active' : '' }}"
                >
                    <i class="fa-solid fa-table-columns nav-icon"></i>
                    <span>Dashboard</span>
                </a>

                <a
                    href="{{ route('bidan.monitoringbalita') }}"
                    class="nav-item {{ request()->routeIs('bidan.monitoringbalita', 'bidan.balita.kms') ? 'active' : '' }}"
                >
                    <i class="fa-solid fa-child nav-icon"></i>
                    <span>Monitoring Balita</span>
                </a>

                <a
                    href="{{ route('bidan.verifikasi') }}"
                    class="nav-item {{ request()->routeIs('bidan.verifikasi') ? 'active' : '' }}"
                >
                    <i class="fa-solid fa-clipboard-check nav-icon"></i>
                    <span>Verifikasi Pengukuran</span>
                </a>
            @else
                <a
                    href="{{ route('kader.dashboard') }}"
                    class="nav-item {{ request()->routeIs('kader.dashboard') ? 'active' : '' }}"
                >
                    <i class="fa-solid fa-table-columns nav-icon"></i>
                    <span>Dashboard</span>
                </a>

                <a
                    href="{{ route('kader.monitoringbalita') }}"
                    class="nav-item {{ request()->routeIs('kader.monitoringbalita', 'kader.balita.tambah', 'kader.balita.edit', 'kader.balita.kms', 'kader.balita.pengukuran.*') ? 'active' : '' }}"
                >
                    <i class="fa-solid fa-child nav-icon"></i>
                    <span>Monitoring Balita</span>
                </a>

                <a
                    href="{{ route('kader.jadwal') }}"
                    class="nav-item {{ request()->routeIs('kader.jadwal') ? 'active' : '' }}"
                >
                    <i class="fa-regular fa-calendar-days nav-icon"></i>
                    <span>Jadwal</span>
                </a>

                <a
                    href="{{ route('kader.edukasi') }}"
                    class="nav-item {{ request()->routeIs('kader.edukasi*') ? 'active' : '' }}"
                >
                    <i class="fa-solid fa-book-open-reader nav-icon"></i>
                    <span>Edukasi</span>
                </a>
            @endif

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

            <span class="topbar-posyandu">
                <i class="fa-solid fa-location-dot"></i>
                Posyandu Jambu 77 - Desa Rowo Indah
            </span>

            <div class="topbar-right">

                <div class="topbar-meta">
                    <i class="fa-regular fa-calendar"></i>
                    <span id="today-label"></span>
                </div>

                @if (Auth::check() && Auth::user()->role === 'kader')
                    @php
                        $nowTimestamp = now('Asia/Jakarta')->timestamp;
                        $kaderNotifs = collect(\Illuminate\Support\Facades\Cache::get('kader_rejection_notifications', []))
                            ->filter(fn ($n) => ($n['expires_at'] ?? PHP_INT_MAX) > $nowTimestamp);
                        $unreadNotifCount = $kaderNotifs->filter(fn ($n) => ! in_array(Auth::id(), $n['read_by'] ?? [], true))->count();
                    @endphp
                    <div class="kader-notif-wrap" style="position: relative;">
                        <button type="button" id="kaderNotifBtn" onclick="toggleKaderNotif()" title="Notifikasi Penolakan"
                            style="position: relative; background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; width: 40px; height: 40px; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; color: #475569; transition: all 0.15s ease; box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);">
                            <i class="fa-regular fa-bell" style="font-size: 16px;"></i>
                            @if ($unreadNotifCount > 0)
                                <span id="kaderNotifBadge"
                                    style="position: absolute; top: -5px; right: -5px; min-width: 19px; height: 19px; padding: 0 5px; border-radius: 999px; background: #e11d48; color: #fff; font-size: 11px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; border: 2px solid #fff; box-shadow: 0 2px 6px rgba(225, 29, 72, 0.35);">
                                    {{ $unreadNotifCount }}
                                </span>
                            @endif
                        </button>

                        <div id="kaderNotifDropdown" hidden
                            style="position: absolute; right: 0; top: 48px; width: 350px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; box-shadow: 0 18px 40px rgba(15, 23, 42, 0.14); z-index: 999; overflow: hidden;">
                            <div style="display: flex; align-items: center; justify-content: space-between; padding: 14px 16px; background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <i class="fa-solid fa-bell" style="color: #9f1239; font-size: 14px;"></i>
                                    <span style="font-size: 13px; font-weight: 700; color: #0f172a;">Notifikasi Penolakan</span>
                                </div>
                                @if ($unreadNotifCount > 0)
                                    <span style="font-size: 11px; font-weight: 700; color: #be123c; background: #ffe4e6; padding: 2px 8px; border-radius: 999px;">
                                        {{ $unreadNotifCount }} Baru
                                    </span>
                                @else
                                    <span style="font-size: 11px; font-weight: 600; color: #64748b;">
                                        Terbaca
                                    </span>
                                @endif
                            </div>

                            <div style="max-height: 340px; overflow-y: auto; padding: 10px;">
                                @forelse ($kaderNotifs as $notif)
                                    @php
                                        $isUnread = ! in_array(Auth::id(), $notif['read_by'] ?? [], true);
                                    @endphp
                                    <div style="display: flex; gap: 11px; padding: 11px 12px; border-radius: 12px; margin-bottom: 8px; border: 1px solid {{ $isUnread ? '#fecdd3' : '#e2e8f0' }}; background: {{ $isUnread ? '#fff1f2' : '#f8fafc' }};">
                                        <div style="width: 34px; height: 34px; border-radius: 10px; background: #ffe4e6; color: #be123c; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 14px;">
                                            <i class="fa-solid fa-ban"></i>
                                        </div>
                                        <div style="flex: 1; min-width: 0;">
                                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 6px;">
                                                <span style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: #be123c;">
                                                    Ditolak Bidan
                                                </span>
                                                @if ($isUnread)
                                                    <span style="width: 7px; height: 7px; border-radius: 50%; background: #e11d48; flex-shrink: 0;"></span>
                                                @endif
                                            </div>
                                            <div style="font-size: 13.5px; font-weight: 700; color: #0f172a; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                                {{ $notif['nama_balita'] ?? '-' }}
                                            </div>
                                            <div style="font-size: 12px; color: #475569; margin-top: 1px;">
                                                NIK: <span style="font-weight: 600; color: #334155;">{{ $notif['nik_balita'] ?? '-' }}</span>
                                            </div>
                                            <div style="display: flex; align-items: center; justify-content: space-between; margin-top: 6px; font-size: 11px; color: #64748b;">
                                                <span><i class="fa-regular fa-calendar" style="margin-right: 4px;"></i>{{ $notif['tanggal_pengukuran'] ?? '-' }}</span>
                                                <span>{{ $notif['created_at'] ?? '' }}</span>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div style="text-align: center; padding: 28px 16px; color: #64748b;">
                                        <div style="width: 44px; height: 44px; margin: 0 auto 10px; border-radius: 50%; background: #f1f5f9; color: #94a3b8; display: flex; align-items: center; justify-content: center; font-size: 18px;">
                                            <i class="fa-regular fa-bell-slash"></i>
                                        </div>
                                        <div style="font-size: 13px; font-weight: 600; color: #334155;">Tidak ada notifikasi</div>
                                        <div style="font-size: 12px; color: #94a3b8; margin-top: 2px;">Penolakan pengukuran dari bidan akan muncul di sini.</div>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                @endif

                @auth
                    <div class="topbar-user">
                        <div class="user-avatar">
                            {{ strtoupper(substr(Auth::user()->nama, 0, 1)) }}
                        </div>
                        <div class="user-info">
                            <span class="user-name">{{ Auth::user()->nama }}</span>
                            <span class="user-role">{{ ucfirst(Auth::user()->role) }}</span>
                        </div>
                    </div>
                @endauth

            </div>

        </header>


        @yield('content')

    </div>

</div>


<script>

    function toggleKaderNotif() {
        const dropdown = document.getElementById('kaderNotifDropdown');
        if (!dropdown) return;
        const willOpen = dropdown.hidden;
        dropdown.hidden = !willOpen;

        const badge = document.getElementById('kaderNotifBadge');
        if (willOpen && badge) {
            fetch('{{ route('kader.notifikasi.read') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            }).then(() => {
                badge.remove();
            }).catch(() => {});
        }
    }

    document.addEventListener('click', function (e) {
        const wrap = document.querySelector('.kader-notif-wrap');
        const dropdown = document.getElementById('kaderNotifDropdown');
        if (wrap && dropdown && !wrap.contains(e.target)) {
            dropdown.hidden = true;
        }
    });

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
