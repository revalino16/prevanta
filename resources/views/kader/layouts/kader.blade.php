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
                                <span id="kaderNotifStatusBadge"
                                    style="{{ $unreadNotifCount > 0 ? 'font-size: 11px; font-weight: 700; color: #be123c; background: #ffe4e6; padding: 2px 8px; border-radius: 999px;' : 'font-size: 11px; font-weight: 600; color: #64748b;' }}">
                                    {{ $unreadNotifCount > 0 ? $unreadNotifCount.' Baru' : 'Terbaca' }}
                                </span>
                            </div>

                            <div id="kaderNotifList" style="max-height: 340px; overflow-y: auto; padding: 10px;">
                                @forelse ($kaderNotifs as $notif)
                                    @php
                                        $isUnread = ! in_array(Auth::id(), $notif['read_by'] ?? [], true);
                                        $notifId = $notif['id'] ?? '';
                                        $namaBalitaNotif = $notif['nama_balita'] ?? '-';
                                    @endphp
                                    <div
                                        class="kader-notif-item"
                                        data-notif-id="{{ $notifId }}"
                                        style="display: flex; gap: 11px; padding: 11px 12px; border-radius: 12px; margin-bottom: 8px; border: 1px solid {{ $isUnread ? '#fecdd3' : '#e2e8f0' }}; background: {{ $isUnread ? '#fff1f2' : '#f8fafc' }};"
                                    >
                                        <div style="width: 34px; height: 34px; border-radius: 10px; background: #ffe4e6; color: #be123c; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 14px;">
                                            <i class="fa-solid fa-ban"></i>
                                        </div>
                                        <div style="flex: 1; min-width: 0;">
                                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 6px;">
                                                <div style="display: flex; align-items: center; gap: 6px;">
                                                    <span style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: #be123c;">
                                                        Ditolak Bidan
                                                    </span>
                                                    @if ($isUnread)
                                                        <span class="kader-notif-unread-dot" style="width: 7px; height: 7px; border-radius: 50%; background: #e11d48; flex-shrink: 0;"></span>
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
                                                        <i class="fa-regular fa-trash-can"></i>
                                                    </button>
                                                @endif
                                            </div>
                                            <div style="font-size: 13.5px; font-weight: 700; color: #0f172a; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                                {{ $namaBalitaNotif }}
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
                                    <div class="kader-notif-empty" style="text-align: center; padding: 28px 16px; color: #64748b;">
                                        <div style="width: 44px; height: 44px; margin: 0 auto 10px; border-radius: 50%; background: #f1f5f9; color: #94a3b8; display: flex; align-items: center; justify-content: center; font-size: 18px;">
                                            <i class="fa-regular fa-bell-slash"></i>
                                        </div>
                                        <div style="font-size: 13px; font-weight: 600; color: #334155;">Tidak ada notifikasi</div>
                                        <div style="font-size: 12px; color: #94a3b8; margin-top: 2px;">Penolakan pengukuran dari bidan akan muncul di sini.</div>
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
                                    <i class="fa-regular fa-trash-can"></i>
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
                @endauth

            </div>

        </header>


        @yield('content')

    </div>

</div>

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
                const statusBadge = document.getElementById('kaderNotifStatusBadge');
                if (statusBadge) {
                    statusBadge.textContent = 'Terbaca';
                    statusBadge.style.cssText = 'font-size: 11px; font-weight: 600; color: #64748b;';
                }
            }).catch(() => {});
        }
    }

    document.addEventListener('click', function (e) {
        const wrap = document.querySelector('.kader-notif-wrap');
        const dropdown = document.getElementById('kaderNotifDropdown');
        const modal = document.getElementById('kaderNotifConfirmModal');
        if (wrap && dropdown && !wrap.contains(e.target) && !(modal && modal.contains(e.target))) {
            dropdown.hidden = true;
        }
    });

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
                <div class="kader-notif-empty" style="text-align: center; padding: 28px 16px; color: #64748b;">
                    <div style="width: 44px; height: 44px; margin: 0 auto 10px; border-radius: 50%; background: #f1f5f9; color: #94a3b8; display: flex; align-items: center; justify-content: center; font-size: 18px;">
                        <i class="fa-regular fa-bell-slash"></i>
                    </div>
                    <div style="font-size: 13px; font-weight: 600; color: #334155;">Tidak ada notifikasi</div>
                    <div style="font-size: 12px; color: #94a3b8; margin-top: 2px;">Penolakan pengukuran dari bidan akan muncul di sini.</div>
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
                        notifStatusBadge.style.cssText = 'font-size: 11px; font-weight: 600; color: #64748b;';
                    }
                } else {
                    if (badge) {
                        badge.textContent = String(unreadCount);
                    }
                    if (notifStatusBadge) {
                        notifStatusBadge.textContent = `${unreadCount} Baru`;
                        notifStatusBadge.style.cssText = 'font-size: 11px; font-weight: 700; color: #be123c; background: #ffe4e6; padding: 2px 8px; border-radius: 999px;';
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

</script>

@stack('scripts')

</body>


</html>
