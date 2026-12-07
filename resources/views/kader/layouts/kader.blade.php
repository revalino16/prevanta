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

    @vite(['resources/css/vendor/fontawesome.css', 'resources/css/kader/layout.css'])

    @stack('styles')

</head>


<body>

<div class="app app-kader">

    <div id="sidebarBackdrop" class="sidebar-backdrop" hidden></div>

    {{-- SIDEBAR --}}
    <aside id="appSidebar" class="sidebar" aria-label="Menu navigasi utama">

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
            <button
                type="button"
                id="sidebarCloseBtn"
                class="sidebar-close-btn"
                aria-label="Tutup menu navigasi"
            >
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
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
    <div id="appMain" class="main">

        {{-- TOPBAR --}}
        <header class="topbar">

            <div class="topbar-left">
                <a
                    href="{{ Auth::user()->role === 'bidan' ? route('bidan.dashboard') : route('kader.dashboard') }}"
                    class="mobile-brand-header"
                    aria-label="Prevanta Beranda"
                >
                    <span class="mobile-brand-logo">
                        <img src="{{ asset('images/logo.png') }}" alt="Prevanta">
                    </span>
                    <span class="mobile-brand-meta">
                        <span class="mobile-brand-title">Prevanta</span>
                        <span class="mobile-brand-loc">
                            <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                            <span>Posyandu Jambu 77</span>
                        </span>
                    </span>
                </a>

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

                @if (Auth::check() && Auth::user()->role === 'kader')
                    @php
                        $nowTimestamp = now('Asia/Jakarta')->timestamp;
                        $kaderNotifs = collect(\Illuminate\Support\Facades\Cache::get('kader_rejection_notifications', []))
                            ->filter(fn ($n) => ($n['expires_at'] ?? PHP_INT_MAX) > $nowTimestamp);
                        $unreadNotifCount = $kaderNotifs->filter(fn ($n) => ! in_array(Auth::id(), $n['read_by'] ?? [], true))->count();
                    @endphp
                    <div class="kader-notif-wrap">
                        <button
                            type="button"
                            id="kaderNotifBtn"
                            class="kader-notif-btn"
                            onclick="toggleKaderNotif()"
                            title="Notifikasi Penolakan"
                            aria-label="Notifikasi Penolakan"
                            aria-expanded="false"
                            aria-controls="kaderNotifDropdown"
                        >
                            <i class="fa-regular fa-bell" aria-hidden="true"></i>
                            @if ($unreadNotifCount > 0)
                                <span id="kaderNotifBadge" class="kader-notif-badge">
                                    {{ $unreadNotifCount }}
                                </span>
                            @endif
                        </button>

                        <div id="kaderNotifDropdown" class="kader-notif-dropdown" hidden>
                            <div class="kader-notif-head">
                                <div class="kader-notif-head-title">
                                    <i class="fa-solid fa-bell" aria-hidden="true"></i>
                                    <span>Notifikasi Penolakan</span>
                                </div>
                                <span
                                    id="kaderNotifStatusBadge"
                                    class="kader-notif-status {{ $unreadNotifCount > 0 ? 'has-unread' : '' }}"
                                >
                                    {{ $unreadNotifCount > 0 ? $unreadNotifCount.' Baru' : 'Terbaca' }}
                                </span>
                            </div>

                            <div id="kaderNotifList" class="kader-notif-list">
                                @forelse ($kaderNotifs as $notif)
                                    @php
                                        $isUnread = ! in_array(Auth::id(), $notif['read_by'] ?? [], true);
                                        $notifId = $notif['id'] ?? '';
                                        $namaBalitaNotif = $notif['nama_balita'] ?? '-';
                                    @endphp
                                    <div
                                        class="kader-notif-item {{ $isUnread ? 'is-unread' : '' }}"
                                        data-notif-id="{{ $notifId }}"
                                    >
                                        <div class="kader-notif-item-icon">
                                            <i class="fa-solid fa-ban" aria-hidden="true"></i>
                                        </div>
                                        <div class="kader-notif-item-body">
                                            <div class="kader-notif-item-top">
                                                <div class="kader-notif-item-label-wrap">
                                                    <span class="kader-notif-item-label">Ditolak Bidan</span>
                                                    @if ($isUnread)
                                                        <span class="kader-notif-unread-dot"></span>
                                                    @endif
                                                </div>
                                                @if ($notifId !== '')
                                                    <button
                                                        type="button"
                                                        class="kader-notif-delete-btn"
                                                        data-notif-id="{{ $notifId }}"
                                                        data-notif-nama="{{ $namaBalitaNotif }}"
                                                        data-delete-url="{{ route('kader.notifikasi.destroy', ['notificationId' => $notifId]) }}"
                                                        title="Hapus notifikasi"
                                                        aria-label="Hapus notifikasi penolakan {{ $namaBalitaNotif }}"
                                                    >
                                                        <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                                                    </button>
                                                @endif
                                            </div>
                                            <div class="kader-notif-item-name">
                                                {{ $namaBalitaNotif }}
                                            </div>
                                            <div class="kader-notif-item-nik">
                                                NIK: <span>{{ $notif['nik_balita'] ?? '-' }}</span>
                                            </div>
                                            <div class="kader-notif-item-meta">
                                                <span><i class="fa-regular fa-calendar" aria-hidden="true"></i>{{ $notif['tanggal_pengukuran'] ?? '-' }}</span>
                                                <span>{{ $notif['created_at'] ?? '' }}</span>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="kader-notif-empty">
                                        <div class="kader-notif-empty-icon">
                                            <i class="fa-regular fa-bell-slash" aria-hidden="true"></i>
                                        </div>
                                        <div class="kader-notif-empty-title">Tidak ada notifikasi</div>
                                        <div class="kader-notif-empty-sub">Penolakan pengukuran dari bidan akan muncul di sini.</div>
                                    </div>
                                @endforelse
                            </div>

                            <div id="kaderNotifFooter" class="kader-notif-footer" @if ($kaderNotifs->isEmpty()) hidden @endif>
                                <span id="kaderNotifCountLabel" class="kader-notif-count-label">{{ $kaderNotifs->count() }} notifikasi</span>
                                <button
                                    type="button"
                                    id="kaderNotifDeleteAllBtn"
                                    class="kader-notif-clear-btn"
                                    data-delete-all-url="{{ route('kader.notifikasi.destroy-all') }}"
                                >
                                    <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                                    <span>Hapus Semua</span>
                                </button>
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

                    <button
                        type="button"
                        id="mobileLogoutTrigger"
                        class="mobile-avatar-btn"
                        aria-label="Menu akun dan keluar"
                        title="Keluar Akun"
                    >
                        <span class="mobile-avatar-circle">
                            {{ strtoupper(substr(Auth::user()->nama, 0, 1)) }}
                        </span>
                        <span class="mobile-avatar-online" aria-hidden="true"></span>
                    </button>
                @endauth

            </div>

        </header>


        @yield('content')

    </div>

    {{-- FLOATING PILL BOTTOM NAVIGATION BAR (Mobile & Tablet <= 1024px, Selaras prevanta_mobile) --}}
    <nav
        class="pm-bottom-nav {{ Auth::user()->role === 'bidan' ? 'pm-bottom-nav--3' : 'pm-bottom-nav--4' }}"
        aria-label="Navigasi utama"
    >
        @if(Auth::user()->role === 'bidan')
            <a
                href="{{ route('bidan.dashboard') }}"
                class="pm-bottom-nav-item {{ request()->routeIs('bidan.dashboard') ? 'active' : '' }}"
                aria-current="{{ request()->routeIs('bidan.dashboard') ? 'page' : 'false' }}"
            >
                <i class="fa-solid fa-house" aria-hidden="true"></i>
                <span>Dasbor</span>
            </a>

            <a
                href="{{ route('bidan.monitoringbalita') }}"
                class="pm-bottom-nav-item {{ request()->routeIs('bidan.monitoringbalita', 'bidan.balita.kms') ? 'active' : '' }}"
                aria-current="{{ request()->routeIs('bidan.monitoringbalita', 'bidan.balita.kms') ? 'page' : 'false' }}"
            >
                <i class="fa-solid fa-face-smile" aria-hidden="true"></i>
                <span>Monitoring</span>
            </a>

            <a
                href="{{ route('bidan.verifikasi') }}"
                class="pm-bottom-nav-item {{ request()->routeIs('bidan.verifikasi') ? 'active' : '' }}"
                aria-current="{{ request()->routeIs('bidan.verifikasi') ? 'page' : 'false' }}"
            >
                <i class="fa-regular fa-circle-check" aria-hidden="true"></i>
                <span>Verifikasi</span>
            </a>
        @else
            <a
                href="{{ route('kader.dashboard') }}"
                class="pm-bottom-nav-item {{ request()->routeIs('kader.dashboard') ? 'active' : '' }}"
                aria-current="{{ request()->routeIs('kader.dashboard') ? 'page' : 'false' }}"
            >
                <i class="fa-solid fa-house" aria-hidden="true"></i>
                <span>Dashboard</span>
            </a>

            <a
                href="{{ route('kader.monitoringbalita') }}"
                class="pm-bottom-nav-item {{ request()->routeIs('kader.monitoringbalita', 'kader.balita.tambah', 'kader.balita.edit', 'kader.balita.kms', 'kader.balita.pengukuran.*') ? 'active' : '' }}"
                aria-current="{{ request()->routeIs('kader.monitoringbalita', 'kader.balita.tambah', 'kader.balita.edit', 'kader.balita.kms', 'kader.balita.pengukuran.*') ? 'page' : 'false' }}"
            >
                <i class="fa-solid fa-face-smile" aria-hidden="true"></i>
                <span>Monitoring</span>
            </a>

            <a
                href="{{ route('kader.jadwal') }}"
                class="pm-bottom-nav-item {{ request()->routeIs('kader.jadwal') ? 'active' : '' }}"
                aria-current="{{ request()->routeIs('kader.jadwal') ? 'page' : 'false' }}"
            >
                <i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
                <span>Jadwal</span>
            </a>

            <a
                href="{{ route('kader.edukasi') }}"
                class="pm-bottom-nav-item {{ request()->routeIs('kader.edukasi*') ? 'active' : '' }}"
                aria-current="{{ request()->routeIs('kader.edukasi*') ? 'page' : 'false' }}"
            >
                <i class="fa-solid fa-book-open" aria-hidden="true"></i>
                <span>Edukasi</span>
            </a>
        @endif
    </nav>

</div>

@auth
    {{-- MODAL KONFIRMASI KELUAR AKUN (Selaras KaderHeader._showLogoutDialog prevanta_mobile) --}}
    <div
        id="mobileLogoutModal"
        class="pm-logout-backdrop"
        role="dialog"
        aria-modal="true"
        aria-labelledby="pm-logout-title"
        hidden
    >
        <div class="pm-logout-card">
            <div class="pm-logout-avatar">
                {{ strtoupper(substr(Auth::user()->nama, 0, 1)) }}
            </div>
            <h3 id="pm-logout-title" class="pm-logout-name">{{ Auth::user()->nama }}</h3>
            <span class="pm-logout-role">{{ strtoupper(Auth::user()->role) }}</span>
            <hr class="pm-logout-divider">
            <p class="pm-logout-text">Apakah Anda yakin ingin keluar dari akun ini?</p>
            <div class="pm-logout-actions">
                <button type="button" id="btnCancelMobileLogout" class="pm-logout-btn-cancel">
                    Batal
                </button>
                <form action="{{ route('logout') }}" method="POST" class="pm-logout-form">
                    @csrf
                    <button type="submit" class="pm-logout-btn-confirm">
                        <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
@endauth

@if (Auth::check() && Auth::user()->role === 'kader')
    {{-- MODAL KONFIRMASI HAPUS NOTIFIKASI PENOLAKAN --}}
    <div
        id="kaderNotifConfirmModal"
        class="kn-modal-backdrop"
        role="dialog"
        aria-modal="true"
        aria-labelledby="kn-confirm-title"
        hidden
    >
        <div class="kn-modal-card">
            <div class="kn-modal-icon">
                <i class="fa-solid fa-trash-can"></i>
            </div>
            <h3 id="kn-confirm-title" class="kn-modal-title">Hapus Notifikasi Penolakan?</h3>
            <p id="kn-confirm-text" class="kn-modal-text">
                Apakah Anda yakin ingin menghapus notifikasi penolakan ini? Notifikasi yang dihapus tidak dapat dikembalikan.
            </p>
            <p id="kn-confirm-error" class="kn-modal-error" role="alert" hidden></p>
            <div class="kn-modal-actions">
                <button type="button" id="btnCloseKaderNotifModal" class="kn-btn-cancel">
                    Batal
                </button>
                <button type="button" id="btnConfirmKaderNotifModal" class="kn-btn-delete">
                    Ya, Hapus Notifikasi
                </button>
            </div>
        </div>
    </div>
@endif

<script>

    function toggleKaderNotif() {
        const dropdown = document.getElementById('kaderNotifDropdown');
        const btn = document.getElementById('kaderNotifBtn');
        if (!dropdown) return;
        const willOpen = dropdown.hidden;
        dropdown.hidden = !willOpen;
        btn?.setAttribute('aria-expanded', willOpen ? 'true' : 'false');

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
                const statusBadge = document.getElementById('kaderNotifStatusBadge');
                if (statusBadge) {
                    statusBadge.textContent = 'Terbaca';
                    statusBadge.classList.remove('has-unread');
                }
            }).catch(() => {});
        }
    }

    document.addEventListener('click', function (e) {
        const wrap = document.querySelector('.kader-notif-wrap');
        const dropdown = document.getElementById('kaderNotifDropdown');
        const btn = document.getElementById('kaderNotifBtn');
        const modal = document.getElementById('kaderNotifConfirmModal');
        if (wrap && dropdown && !wrap.contains(e.target) && !(modal && modal.contains(e.target))) {
            dropdown.hidden = true;
            btn?.setAttribute('aria-expanded', 'false');
        }
    });

    (() => {
        const sidebar = document.getElementById('appSidebar');
        const backdrop = document.getElementById('sidebarBackdrop');
        const openBtn = document.getElementById('sidebarToggleBtn');
        const closeBtn = document.getElementById('sidebarCloseBtn');
        const mainEl = document.getElementById('appMain');
        const desktopMq = window.matchMedia('(min-width: 1025px)');

        if (!sidebar || !openBtn) {
            return;
        }

        const syncDrawerRole = () => {
            if (desktopMq.matches) {
                sidebar.classList.remove('is-open');
                sidebar.removeAttribute('role');
                sidebar.removeAttribute('aria-modal');
                if (backdrop) {
                    backdrop.classList.remove('is-open');
                    backdrop.hidden = true;
                }
                if (mainEl) {
                    mainEl.inert = false;
                }
                document.body.classList.remove('drawer-open');
                openBtn.setAttribute('aria-expanded', 'false');
            }
        };

        const openDrawer = () => {
            if (desktopMq.matches) return;
            const dropdown = document.getElementById('kaderNotifDropdown');
            if (dropdown) {
                dropdown.hidden = true;
                document.getElementById('kaderNotifBtn')?.setAttribute('aria-expanded', 'false');
            }
            sidebar.setAttribute('role', 'dialog');
            sidebar.setAttribute('aria-modal', 'true');
            if (backdrop) {
                backdrop.hidden = false;
                requestAnimationFrame(() => backdrop.classList.add('is-open'));
            }
            sidebar.classList.add('is-open');
            if (mainEl) {
                mainEl.inert = true;
            }
            document.body.classList.add('drawer-open');
            openBtn.setAttribute('aria-expanded', 'true');
            closeBtn?.focus({ preventScroll: true });
        };

        const closeDrawer = (restoreFocus = true) => {
            if (!sidebar.classList.contains('is-open')) return;
            sidebar.classList.remove('is-open');
            sidebar.removeAttribute('role');
            sidebar.removeAttribute('aria-modal');
            if (backdrop) {
                backdrop.classList.remove('is-open');
                window.setTimeout(() => {
                    if (!sidebar.classList.contains('is-open')) {
                        backdrop.hidden = true;
                    }
                }, 230);
            }
            if (mainEl) {
                mainEl.inert = false;
            }
            document.body.classList.remove('drawer-open');
            openBtn.setAttribute('aria-expanded', 'false');
            if (restoreFocus) {
                openBtn.focus({ preventScroll: true });
            }
        };

        openBtn.addEventListener('click', openDrawer);
        closeBtn?.addEventListener('click', () => closeDrawer(true));
        backdrop?.addEventListener('click', () => closeDrawer(true));

        sidebar.querySelectorAll('.nav-item').forEach((link) => {
            link.addEventListener('click', () => closeDrawer(false));
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && sidebar.classList.contains('is-open')) {
                closeDrawer(true);
            }
        });

        desktopMq.addEventListener('change', syncDrawerRole);
        syncDrawerRole();
    })();

    (() => {
        const modal = document.getElementById('kaderNotifConfirmModal');
        const notifList = document.getElementById('kaderNotifList');
        const notifFooter = document.getElementById('kaderNotifFooter');
        const notifCountLabel = document.getElementById('kaderNotifCountLabel');
        const notifStatusBadge = document.getElementById('kaderNotifStatusBadge');
        const btnDeleteAll = document.getElementById('kaderNotifDeleteAllBtn');
        const titleEl = document.getElementById('kn-confirm-title');
        const textEl = document.getElementById('kn-confirm-text');
        const errorEl = document.getElementById('kn-confirm-error');
        const btnCloseModal = document.getElementById('btnCloseKaderNotifModal');
        const btnConfirmModal = document.getElementById('btnConfirmKaderNotifModal');

        if (!modal || !notifList) {
            return;
        }

        let pendingDelete = null;
        let lastTriggerEl = null;
        let isSubmitting = false;

        const renderEmptyState = () => {
            notifList.innerHTML = `
                <div class="kader-notif-empty">
                    <div class="kader-notif-empty-icon">
                        <i class="fa-regular fa-bell-slash" aria-hidden="true"></i>
                    </div>
                    <div class="kader-notif-empty-title">Tidak ada notifikasi</div>
                    <div class="kader-notif-empty-sub">Penolakan pengukuran dari bidan akan muncul di sini.</div>
                </div>
            `;
        };

        const syncNotifCounts = (unreadCount) => {
            const remaining = notifList.querySelectorAll('.kader-notif-item').length;

            if (notifCountLabel) {
                notifCountLabel.textContent = `${remaining} notifikasi`;
            }

            if (notifFooter) {
                notifFooter.hidden = remaining === 0;
            }

            if (remaining === 0 && !notifList.querySelector('.kader-notif-empty')) {
                renderEmptyState();
            }

            const badge = document.getElementById('kaderNotifBadge');
            if (typeof unreadCount === 'number') {
                if (unreadCount <= 0) {
                    badge?.remove();
                    if (notifStatusBadge) {
                        notifStatusBadge.textContent = 'Terbaca';
                        notifStatusBadge.classList.remove('has-unread');
                    }
                } else {
                    if (badge) {
                        badge.textContent = String(unreadCount);
                    }
                    if (notifStatusBadge) {
                        notifStatusBadge.textContent = `${unreadCount} Baru`;
                        notifStatusBadge.classList.add('has-unread');
                    }
                }
            }
        };

        const setModalDescription = (prefix, highlight, suffix) => {
            textEl.textContent = '';
            textEl.appendChild(document.createTextNode(prefix));
            const strong = document.createElement('strong');
            strong.textContent = highlight;
            textEl.appendChild(strong);
            textEl.appendChild(document.createTextNode(suffix));
        };

        const openModal = (config, triggerEl) => {
            pendingDelete = config;
            lastTriggerEl = triggerEl;
            isSubmitting = false;

            titleEl.textContent = config.title;
            setModalDescription(config.prefix, config.highlight, config.suffix);
            btnConfirmModal.textContent = config.confirmLabel;
            btnConfirmModal.disabled = false;
            errorEl.hidden = true;
            errorEl.textContent = '';

            modal.hidden = false;
            modal.classList.add('is-open');
            btnCloseModal?.focus();
        };

        const closeModal = () => {
            if (isSubmitting) {
                return;
            }

            modal.classList.remove('is-open');
            modal.hidden = true;
            pendingDelete = null;

            if (lastTriggerEl && document.body.contains(lastTriggerEl)) {
                lastTriggerEl.focus();
            }
            lastTriggerEl = null;
        };

        notifList.addEventListener('click', (event) => {
            const deleteBtn = event.target.closest('.kader-notif-delete-btn');
            if (!deleteBtn) {
                return;
            }

            event.stopPropagation();

            openModal({
                mode: 'single',
                notifId: deleteBtn.dataset.notifId || '',
                url: deleteBtn.dataset.deleteUrl || '',
                title: 'Hapus Notifikasi Penolakan?',
                prefix: 'Apakah Anda yakin ingin menghapus notifikasi penolakan pengukuran untuk ',
                highlight: deleteBtn.dataset.notifNama || 'balita ini',
                suffix: '? Notifikasi yang dihapus tidak dapat dikembalikan.',
                confirmLabel: 'Ya, Hapus Notifikasi',
            }, deleteBtn);
        });

        btnDeleteAll?.addEventListener('click', (event) => {
            event.stopPropagation();
            const totalItems = notifList.querySelectorAll('.kader-notif-item').length;
            if (totalItems === 0) {
                return;
            }

            openModal({
                mode: 'all',
                url: btnDeleteAll.dataset.deleteAllUrl || '',
                title: 'Hapus Semua Notifikasi?',
                prefix: 'Apakah Anda yakin ingin menghapus semua notifikasi penolakan (',
                highlight: `${totalItems} notifikasi`,
                suffix: ')? Notifikasi yang dihapus tidak dapat dikembalikan.',
                confirmLabel: 'Ya, Hapus Semua',
            }, btnDeleteAll);
        });

        btnCloseModal?.addEventListener('click', closeModal);

        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                closeModal();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && modal.classList.contains('is-open')) {
                closeModal();
            }
        });

        btnConfirmModal?.addEventListener('click', async () => {
            if (!pendingDelete || isSubmitting) {
                return;
            }

            isSubmitting = true;
            btnConfirmModal.disabled = true;
            btnConfirmModal.textContent = 'Menghapus...';
            errorEl.hidden = true;
            errorEl.textContent = '';

            try {
                const response = await fetch(pendingDelete.url, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                    },
                });

                const data = await response.json().catch(() => ({}));

                if (!response.ok || !data.ok) {
                    throw new Error(data.message || 'Gagal menghapus notifikasi.');
                }

                if (pendingDelete.mode === 'all') {
                    notifList.querySelectorAll('.kader-notif-item').forEach((item) => item.remove());
                } else {
                    const targetItem = notifList.querySelector(`.kader-notif-item[data-notif-id="${CSS.escape(pendingDelete.notifId)}"]`);
                    targetItem?.remove();
                }

                syncNotifCounts(data.unread_count);
                isSubmitting = false;
                closeModal();
            } catch (error) {
                isSubmitting = false;
                btnConfirmModal.disabled = false;
                btnConfirmModal.textContent = pendingDelete?.confirmLabel || 'Ya, Hapus Notifikasi';
                errorEl.textContent = error.message || 'Gagal menghapus notifikasi. Silakan coba lagi.';
                errorEl.hidden = false;
            }
        });
    })();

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

    (() => {
        const trigger = document.getElementById('mobileLogoutTrigger');
        const modal = document.getElementById('mobileLogoutModal');
        const cancelBtn = document.getElementById('btnCancelMobileLogout');
        if (!trigger || !modal) return;

        const openLogout = () => {
            const dropdown = document.getElementById('kaderNotifDropdown');
            if (dropdown) {
                dropdown.hidden = true;
                document.getElementById('kaderNotifBtn')?.setAttribute('aria-expanded', 'false');
            }
            modal.hidden = false;
            modal.classList.add('is-open');
            cancelBtn?.focus();
        };

        const closeLogout = () => {
            modal.classList.remove('is-open');
            modal.hidden = true;
            trigger.focus();
        };

        trigger.addEventListener('click', openLogout);
        cancelBtn?.addEventListener('click', closeLogout);
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeLogout();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modal.classList.contains('is-open')) closeLogout();
        });
    })();

</script>

@stack('scripts')

</body>


</html>
