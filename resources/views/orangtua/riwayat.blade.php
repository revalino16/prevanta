{{--
    resources/views/orangtua/riwayat.blade.php

    Dikirim dari AnakkuController@riwayat:
      $anak       -> anak terpilih (null jika orang tua belum punya anak)
      $daftarAnak -> semua anak milik orang tua (untuk dropdown "Ganti Anak")
      $riwayat    -> pemeriksaan antropometri, terbaru di atas
      $imunisasi  -> imunisasi & vitamin

    Sidebar / navbar / topbar sudah dari layout, jadi tidak ada di file ini.
--}}
@extends('orangtua.layouts.orangtua')

@section('title', 'Riwayat Pengukuran — Prevanta')

@push('styles')
    @vite('resources/css/orangtua/riwayat.css')
@endpush

@section('content')
@php
    // Format angka Indonesia: 77,8
    $fmt = fn ($n, $d = 1) => number_format((float) $n, $d, ',', '.');
    // Z-score: merah bila di bawah -2 SD atau di atas +3 SD, hijau bila normal
    $zClass = fn ($z) => $z === null ? '' : (($z < -2 || $z > 3) ? 'rw-text-danger' : 'rw-text-ok');
    $zLabel = fn ($z) => $z === null ? '-' : ($z >= 0 ? '+' : '') . number_format((float) $z, 2, '.', '') . ' SD';
    // Warna badge status
    $badge = fn ($s) => match (true) {
        str_contains(strtolower((string) $s), 'sangat pendek'), str_contains(strtolower((string) $s), 'buruk') => 'rw-badge-danger',
        str_contains(strtolower((string) $s), 'pendek'), str_contains(strtolower((string) $s), 'kurang'), str_contains(strtolower((string) $s), 'waspada') => 'rw-badge-warn',
        default => 'rw-badge-ok',
    };
    $activeTab = request()->query('tab') === 'imunisasi' ? 'imunisasi' : 'antropometri';

    // Smart ellipsis tokens persis PrevantaPaginationBar.buildPageTokens
    $buildPageTokens = static function (int $currentPage, int $lastPage): array {
        if ($lastPage <= 1) {
            return [1];
        }
        $safeCurrent = max(1, min($currentPage, $lastPage));
        if ($lastPage <= 5) {
            return range(1, $lastPage);
        }
        if ($safeCurrent <= 3) {
            return [1, 2, 3, 4, null, $lastPage];
        }
        if ($safeCurrent >= $lastPage - 2) {
            return [1, null, $lastPage - 3, $lastPage - 2, $lastPage - 1, $lastPage];
        }
        return [1, null, $safeCurrent - 1, $safeCurrent, $safeCurrent + 1, null, $lastPage];
    };
@endphp

<div class="rw-app">
<div class="rw-content">
@if(!$anak)
    <div class="rw-empty">
        <b>Belum ada data anak</b>
        Data anak Anda belum terdaftar. Silakan hubungi kader posyandu.
    </div>
@else
    <div class="rw-head">
        <div>
            <h1>Riwayat Anak</h1><span class="rw-tag web-desktop-only">Mode Pantau (Read-Only)</span>
            <p>Pantau rekapitulasi pengukuran antropometri, status imunisasi, dan vitamin buah hati Anda.</p>
        </div>
        @if(!empty($anak->status_pendampingan))
        <div class="rw-pendampingan web-desktop-only">
            <span class="rw-dot"></span>
            <div>Status Pendampingan<b>{{ $anak->status_pendampingan }}</b></div>
        </div>
        @endif
    </div>

    {{-- ---------- Anak terpilih ---------- --}}
    @php
        $jk = $anak->is_laki ? 'L' : 'P';
        $nameWords = array_values(array_filter(preg_split('/\s+/', trim((string) ($anak->nama ?? ''))) ?: []));
        $inisial = count($nameWords) >= 2
            ? strtoupper(mb_substr($nameWords[0], 0, 1).mb_substr($nameWords[1], 0, 1))
            : strtoupper(mb_substr((string) ($nameWords[0] ?? 'A'), 0, 1));

        // Format usia (Tahun & Bulan) persis seperti di anakku.blade.php & total bulan untuk mobile
        $tglLahir = !empty($anak->tanggal_lahir) ? \Carbon\Carbon::parse($anak->tanggal_lahir) : null;
        $now = \Carbon\Carbon::now('Asia/Jakarta');
        $usiaBulanTotal = $tglLahir ? (int) $tglLahir->diffInMonths($now) : (int) ($anak->usia_bulan ?? 0);
        $usiaTeks = '';
        if ($tglLahir) {
            $diff = $tglLahir->diff($now);
            $tahun = $diff->y;
            $bulan = $diff->m;
            if ($tahun > 0) {
                $usiaTeks .= $tahun . ' Tahun ';
            }
            $usiaTeks .= $bulan . ' Bulan';
        } elseif (!empty($anak->usia_bulan) && $anak->usia_bulan !== '-') {
            $usiaTeks = $anak->usia_bulan . ' Bulan';
        } else {
            $usiaTeks = '-';
        }
    @endphp

    {{-- MOBILE ANAK SELECTOR CARD (<= 1024px, Selaras AnakSelectorCard prevanta_mobile) --}}
    <section class="pm-rw-child web-mobile-only" aria-label="Anak yang dipilih">
        <div class="pm-rw-child-top">
            <div class="pm-rw-avatar-wrap">
                @if(!empty($anak->foto_profil))
                    <img src="{{ asset($anak->foto_profil) }}" alt="Foto {{ $anak->nama }}" class="pm-rw-avatar-img">
                @else
                    <div class="pm-rw-avatar-init">{{ $inisial }}</div>
                @endif
                <span class="pm-rw-gender pm-rw-gender-{{ $jk }}">{{ $jk }}</span>
            </div>

            <div class="pm-rw-child-meta">
                <div class="pm-rw-child-sub">
                    <span class="pm-rw-months">{{ $usiaBulanTotal }} Bulan</span>
                    <span class="pm-rw-dot">&bull;</span>
                    <span class="pm-rw-jk">{{ $anak->jk_label }}</span>
                </div>
                <h2 class="pm-rw-child-name">{{ $anak->nama }}</h2>
                <div class="pm-rw-child-nik">NIK: {{ $anak->nik }}</div>
            </div>

            @if($daftarAnak->count() > 1)
                <div class="rw-switch pm-rw-switch" id="switchMobile">
                    <button type="button" aria-haspopup="true" aria-expanded="false">
                        <span>Ganti</span>
                        <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                    </button>
                    <ul>
                        @foreach($daftarAnak as $a)
                            <li>
                                <a href="{{ request()->fullUrlWithQuery(['anak' => $a->id, 'page' => 1, 'imunisasi_page' => 1]) }}" class="{{ $a->id == $anak->id ? 'rw-on' : '' }}">
                                    {{ $a->nama }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <hr class="pm-rw-child-divider">

        <div class="pm-rw-child-foot">
            <i class="fa-regular fa-clock" aria-hidden="true"></i>
            <span>{{ $anak->posyandu_nama ?? 'Posyandu Terpadu' }} &bull; Data tersinkronisasi KMS</span>
        </div>
    </section>

    {{-- DESKTOP ANAK SELECTOR CARD (>= 1025px, 100% Tetap Asli) --}}
    <section class="rw-child web-desktop-only">
        <div class="rw-child-row">
            <div class="rw-child-photo">
                @if(!empty($anak->foto_profil))
                    <img src="{{ asset($anak->foto_profil) }}" alt="Foto {{ $anak->nama }}" class="rw-avatar-img">
                @else
                    <div class="rw-avatar-initial">
                        {{ $inisial }}
                    </div>
                @endif
                <span class="rw-gender-badge rw-gender-{{ $jk }}">{{ $jk }}</span>
            </div>
            <div class="rw-child-info">
                <small>Anak yang Dipilih:</small>
                <div class="rw-child-name-row">
                    <h2>{{ $anak->nama }}</h2>
                    <span class="rw-age-pill">
                        <i class="fa-solid fa-cake-candles"></i>
                        {{ $usiaTeks }}
                    </span>
                    @if($tglLahir)
                        <span class="rw-meta-dot">&bull;</span>
                        <span class="rw-meta-birth">Lahir: {{ $tglLahir->translatedFormat('d M Y') }}</span>
                    @endif
                </div>
                <div class="rw-nik">NIK: <code>{{ $anak->nik }}</code> &bull; {{ $anak->posyandu_nama ?? '-' }} &bull; {{ $anak->jk_label }}</div>
            </div>

            @if($daftarAnak->count() > 1)
            <div class="rw-switch" id="switch">
                <button type="button" aria-haspopup="true" aria-expanded="false">
                    <svg viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="16" rx="2"/><path d="M8 9h8M8 13h8M8 17h5"/></svg>
                    Ganti Anak
                    <svg viewBox="0 0 24 24" style="width:12px;height:12px"><path d="M6 9l6 6 6-6"/></svg>
                </button>
                <ul>
                    @foreach($daftarAnak as $a)
                        <li><a href="{{ request()->fullUrlWithQuery(['anak' => $a->id, 'page' => 1, 'imunisasi_page' => 1]) }}" class="{{ $a->id == $anak->id ? 'rw-on' : '' }}">{{ $a->nama }}</a></li>
                    @endforeach
                </ul>
            </div>
            @endif
        </div>
        <div class="rw-child-note">
            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>
            Data yang ditampilkan di bawah ini khusus untuk {{ $anak->nama }}.
        </div>
    </section>

    {{-- ---------- Tab ---------- --}}
    <div class="rw-tabs" role="tablist">
        <button type="button" class="{{ $activeTab === 'antropometri' ? 'rw-on' : '' }}" role="tab" data-tab="antropometri" aria-selected="{{ $activeTab === 'antropometri' ? 'true' : 'false' }}">
            <i class="fa-solid fa-chart-column" aria-hidden="true"></i>
            <span class="web-desktop-only">Pengukuran Antropometri</span>
            <span class="web-mobile-only">Antropometri</span>
        </button>
        <button type="button" class="{{ $activeTab === 'imunisasi' ? 'rw-on' : '' }}" role="tab" data-tab="imunisasi" aria-selected="{{ $activeTab === 'imunisasi' ? 'true' : 'false' }}">
            <i class="fa-solid fa-syringe" aria-hidden="true"></i>
            <span>Imunisasi &amp; Vitamin</span>
        </button>
    </div>

    {{-- ---------- Panel: Antropometri ---------- --}}
    <div class="rw-panel" id="tab-antropometri" @if($activeTab !== 'antropometri') hidden @endif>
        @php
            $isFirstPage = !method_exists($riwayat, 'currentPage') || $riwayat->currentPage() === 1;
        @endphp

        @forelse($riwayat as $p)
            @php
                $tbAlert = $p->z_tb_u !== null && ($p->z_tb_u < -2 || $p->z_tb_u > 3);
                $isLatestCard = $isFirstPage && $loop->first;
                $altSlate = ($loop->index % 2 === 1);
            @endphp
            <article class="rw-exam {{ $isLatestCard ? 'is-latest is-expanded' : 'is-compact' }}">
                <div class="rw-exam-head" data-rw-accordion-trigger>
                    <div class="rw-exam-title">
                        <span class="rw-exam-ico web-desktop-only"><svg viewBox="0 0 24 24"><rect x="3" y="8" width="18" height="8" rx="1.5"/><path d="M7 8v3M11 8v4M15 8v3M19 8v4"/></svg></span>

                        @if($isLatestCard)
                            <span class="pm-rw-badge-latest web-mobile-only" aria-hidden="true">
                                <i class="fa-regular fa-calendar-check"></i>
                            </span>
                        @else
                            <span class="pm-rw-age-box {{ $altSlate ? 'is-alt' : '' }} web-mobile-only" aria-hidden="true">
                                <strong>{{ $p->usia_bulan }}</strong>
                                <small>Bln</small>
                            </span>
                        @endif

                        <div class="rw-exam-title-text">
                            <div class="rw-exam-title-line">
                                <h3>Pemeriksaan Usia {{ $p->usia_bulan }} Bulan</h3>
                                @if($isLatestCard)
                                    <span class="pm-rw-latest-pill web-mobile-only">Terbaru</span>
                                @endif
                            </div>
                            <small>{{ \Carbon\Carbon::parse($p->tanggal_pemeriksaan)->locale('id')->translatedFormat('d F Y') }} &bull; {{ $p->posyandu_nama ?? $anak->posyandu_nama ?? 'Posyandu Terpadu' }}</small>
                        </div>
                    </div>

                    @if(!$isLatestCard)
                        <button
                            type="button"
                            class="pm-rw-chevron web-mobile-only"
                            aria-label="Buka atau tutup detail pemeriksaan"
                            aria-expanded="false"
                        >
                            <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                        </button>
                    @endif

                    @if(!empty($p->verifikator))
                        <div class="rw-verif web-desktop-only">
                            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/></svg>
                            Status: Terverifikasi oleh: <i>{{ $p->verifikator }}</i>
                        </div>
                    @else
                        <div class="rw-verif rw-pending web-desktop-only">
                            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                            Status: Menunggu verifikasi bidan
                        </div>
                    @endif
                </div>

                <div class="rw-exam-body">
                    <div class="pm-rw-verif-bar {{ empty($p->verifikator) ? 'is-pending' : '' }} web-mobile-only">
                        <i class="fa-solid {{ !empty($p->verifikator) ? 'fa-circle-check' : 'fa-clock' }}" aria-hidden="true"></i>
                        @if(!empty($p->verifikator))
                            <span>Verifikasi: <strong>{{ $p->verifikator }}</strong></span>
                        @else
                            <span>Menunggu verifikasi bidan</span>
                        @endif
                    </div>

                    <div class="rw-grid">
                        {{-- Tinggi badan --}}
                        <div class="rw-tile {{ $tbAlert ? 'rw-alert' : '' }}">
                            <div class="rw-tile-label">
                                <span class="pm-tile-name"><i class="fa-solid fa-ruler-horizontal pm-ico-tb" aria-hidden="true"></i><span class="web-desktop-only">Tinggi Badan (TB)</span><span class="web-mobile-only">TB</span></span>
                                <span class="rw-badge {{ $badge($p->status_tb_u) }} web-mobile-only">{{ $p->status_tb_u }}</span>
                            </div>
                            <div class="rw-val-line">
                                <div class="rw-val">{{ $fmt($p->tinggi_badan) }}<small>cm</small></div>
                                <b class="pm-tile-sub {{ $zClass($p->z_tb_u) }} web-mobile-only">{{ $zLabel($p->z_tb_u) }}</b>
                            </div>
                            <div class="rw-row web-desktop-only"><span>Z-Score TB/U</span><b class="{{ $zClass($p->z_tb_u) }}">{{ $zLabel($p->z_tb_u) }}</b></div>
                            <span class="rw-badge {{ $badge($p->status_tb_u) }} web-desktop-only">{{ $p->status_tb_u }}</span>
                        </div>

                        {{-- Berat badan --}}
                        <div class="rw-tile">
                            <div class="rw-tile-label">
                                <span class="pm-tile-name"><i class="fa-solid fa-scale-balanced pm-ico-bb" aria-hidden="true"></i><span class="web-desktop-only">Berat Badan (BB)</span><span class="web-mobile-only">BB</span></span>
                                <span class="rw-badge {{ $badge($p->status_bb_u) }} web-mobile-only">{{ $p->status_bb_u }}</span>
                            </div>
                            <div class="rw-val-line">
                                <div class="rw-val">{{ $fmt($p->berat_badan, 2) }}<small>kg</small></div>
                                <b class="pm-tile-sub {{ $zClass($p->z_bb_u) }} web-mobile-only">{{ $p->status_bb_u }}</b>
                            </div>
                            <div class="rw-row web-desktop-only"><span>Z-Score BB/U</span><b class="{{ $zClass($p->z_bb_u) }}">{{ $zLabel($p->z_bb_u) }}</b></div>
                            <span class="rw-badge {{ $badge($p->status_bb_u) }} web-desktop-only">{{ $p->status_bb_u }}</span>
                        </div>

                        {{-- LiLA --}}
                        <div class="rw-tile">
                            <div class="rw-tile-label">
                                <span class="pm-tile-name"><i class="fa-regular fa-circle pm-ico-lila" aria-hidden="true"></i><span class="web-desktop-only">Lingkar Lengan (LiLA)</span><span class="web-mobile-only">LiLA</span></span>
                                <span class="rw-badge {{ $badge($p->status_lila) }} web-mobile-only">{{ $p->status_lila }}</span>
                            </div>
                            <div class="rw-val-line">
                                <div class="rw-val">{{ $fmt($p->lila) }}<small>cm</small></div>
                                <b class="pm-tile-sub {{ strtolower($p->warna_lila ?? '') === 'merah' ? 'rw-text-danger' : 'rw-text-ok' }} web-mobile-only">{{ $p->warna_lila ?? 'Hijau' }}</b>
                            </div>
                            <div class="rw-row web-desktop-only"><span>Status LiLA</span><b class="{{ strtolower($p->warna_lila ?? '') === 'merah' ? 'rw-text-danger' : (strtolower($p->warna_lila ?? '') === 'hijau' ? 'rw-text-ok' : '') }}">{{ $p->warna_lila ?? 'Kuning' }}</b></div>
                            <span class="rw-badge {{ $badge($p->status_lila) }} web-desktop-only">{{ $p->status_lila }}</span>
                        </div>

                        {{-- Lingkar kepala --}}
                        <div class="rw-tile">
                            <div class="rw-tile-label">
                                <span class="pm-tile-name"><i class="fa-regular fa-face-smile pm-ico-lk" aria-hidden="true"></i><span class="web-desktop-only">Lingkar Kepala (LK)</span><span class="web-mobile-only">LK</span></span>
                                <span class="rw-badge {{ $badge($p->status_lk) }} web-mobile-only">{{ $p->status_lk }}</span>
                            </div>
                            <div class="rw-val-line">
                                <div class="rw-val">{{ $fmt($p->lingkar_kepala) }}<small>cm</small></div>
                                <b class="pm-tile-sub rw-text-ok web-mobile-only">{{ $p->klasifikasi_lk ?? 'Ideal' }}</b>
                            </div>
                            <div class="rw-row web-desktop-only"><span>Klasifikasi</span><b class="rw-text-ok">{{ $p->klasifikasi_lk ?? 'Ideal' }}</b></div>
                            <span class="rw-badge {{ $badge($p->status_lk) }} web-desktop-only">{{ $p->status_lk }}</span>
                        </div>
                    </div>
                </div>
            </article>
        @empty
            <div class="rw-empty">
                <b>Belum ada riwayat pengukuran</b>
                Data akan muncul setelah kader posyandu mencatat pemeriksaan pertama {{ $anak->nama }}.
            </div>
        @endforelse

        @if(method_exists($riwayat, 'total') && $riwayat->total() > 0)
            @php
                $rCur = $riwayat->currentPage();
                $rLast = $riwayat->lastPage();
                $rTokens = $buildPageTokens($rCur, $rLast);
            @endphp
            <div class="pm-pagination-wrap">
                <p class="pm-pagination-summary">
                    Menampilkan {{ $riwayat->firstItem() ?? 0 }}&ndash;{{ $riwayat->lastItem() ?? 0 }} dari {{ $riwayat->total() }} pemeriksaan &bull; Hal {{ $rCur }}/{{ $rLast }}
                </p>

                @if($rLast > 1)
                    <nav class="pm-pagination-bar" aria-label="Navigasi halaman riwayat pemeriksaan">
                        <a
                            href="{{ $riwayat->previousPageUrl() ?: '#' }}"
                            class="pm-page-btn is-nav {{ $riwayat->onFirstPage() ? 'is-disabled' : '' }}"
                            aria-label="Halaman sebelumnya"
                        >
                            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                        </a>

                        @foreach($rTokens as $tok)
                            @if($tok === null)
                                <span class="pm-page-ellipsis" aria-hidden="true">&hellip;</span>
                            @elseif($tok === $rCur)
                                <span class="pm-page-btn is-active" aria-current="page">{{ $tok }}</span>
                            @else
                                <a href="{{ $riwayat->url($tok) }}" class="pm-page-btn">{{ $tok }}</a>
                            @endif
                        @endforeach

                        <a
                            href="{{ $riwayat->nextPageUrl() ?: '#' }}"
                            class="pm-page-btn is-nav {{ $rCur >= $rLast ? 'is-disabled' : '' }}"
                            aria-label="Halaman berikutnya"
                        >
                            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                        </a>
                    </nav>
                @endif

                <div class="pm-pagination-trust">
                    <i class="fa-solid fa-lock" aria-hidden="true"></i>
                    <span>Data terenkripsi dan diverifikasi oleh Puskesmas/Posyandu.</span>
                </div>
            </div>
        @endif
    </div>

    {{-- ---------- Panel: Imunisasi & Vitamin ---------- --}}
    <div class="rw-panel" id="tab-imunisasi" @if($activeTab !== 'imunisasi') hidden @endif>
        @if(!empty($imunisasi) && $imunisasi->count() > 0)
            <div class="rw-imun">
                @foreach($imunisasi as $i)
                    <div class="rw-imun-item">
                        <div>
                            <b>{{ $i->nama }}</b>
                            <small>{{ $i->tanggal ? \Carbon\Carbon::parse($i->tanggal)->locale('id')->translatedFormat('d F Y') : 'Dijadwalkan usia '.$i->usia_target.' bulan' }}</small>
                        </div>
                        <span class="rw-pill {{ $i->tanggal ? 'rw-done' : 'rw-todo' }}">{{ $i->tanggal ? 'Sudah diberikan' : 'Belum diberikan' }}</span>
                    </div>
                @endforeach
            </div>

            @if(method_exists($imunisasi, 'total') && $imunisasi->total() > 0)
                @php
                    $iCur = $imunisasi->currentPage();
                    $iLast = $imunisasi->lastPage();
                    $iTokens = $buildPageTokens($iCur, $iLast);
                @endphp
                <div class="pm-pagination-wrap">
                    <p class="pm-pagination-summary">
                        Menampilkan {{ $imunisasi->firstItem() ?? 0 }}&ndash;{{ $imunisasi->lastItem() ?? 0 }} dari {{ $imunisasi->total() }} riwayat layanan &bull; Hal {{ $iCur }}/{{ $iLast }}
                    </p>

                    @if($iLast > 1)
                        <nav class="pm-pagination-bar" aria-label="Navigasi halaman riwayat imunisasi">
                            <a
                                href="{{ $imunisasi->previousPageUrl() ?: '#' }}"
                                class="pm-page-btn is-nav {{ $imunisasi->onFirstPage() ? 'is-disabled' : '' }}"
                                aria-label="Halaman sebelumnya"
                            >
                                <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                            </a>

                            @foreach($iTokens as $tok)
                                @if($tok === null)
                                    <span class="pm-page-ellipsis" aria-hidden="true">&hellip;</span>
                                @elseif($tok === $iCur)
                                    <span class="pm-page-btn is-active" aria-current="page">{{ $tok }}</span>
                                @else
                                    <a href="{{ $imunisasi->url($tok) }}" class="pm-page-btn">{{ $tok }}</a>
                                @endif
                            @endforeach

                            <a
                                href="{{ $imunisasi->nextPageUrl() ?: '#' }}"
                                class="pm-page-btn is-nav {{ $iCur >= $iLast ? 'is-disabled' : '' }}"
                                aria-label="Halaman berikutnya"
                            >
                                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                            </a>
                        </nav>
                    @endif
                </div>
            @endif
        @else
            <div class="rw-empty">
                <b>Belum ada data imunisasi &amp; vitamin</b>
                Riwayat imunisasi dan vitamin A akan tampil di sini setelah dicatat oleh kader.
            </div>
        @endif
    </div>
@endif
</div>
</div>

<script>
    // Tab Antropometri / Imunisasi
    document.querySelectorAll('.rw-tabs button').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.rw-tabs button').forEach(b => {
                const on = b === btn;
                b.classList.toggle('rw-on', on);
                b.setAttribute('aria-selected', on ? 'true' : 'false');
            });
            document.querySelectorAll('.rw-panel').forEach(p => p.hidden = p.id !== 'tab-' + btn.dataset.tab);
        });
    });

    // Dropdown "Ganti Anak" (Desktop & Mobile)
    document.querySelectorAll('.rw-switch').forEach(sw => {
        const trigger = sw.querySelector('button');
        if (!trigger) return;
        trigger.addEventListener('click', e => {
            e.stopPropagation();
            const open = sw.classList.toggle('rw-open');
            trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    });
    document.addEventListener('click', () => {
        document.querySelectorAll('.rw-switch').forEach(sw => {
            sw.classList.remove('rw-open');
            sw.querySelector('button')?.setAttribute('aria-expanded', 'false');
        });
    });

    // Accordion Pemeriksaan Terdahulu (Mobile & Tablet <= 1024px)
    document.addEventListener('click', (e) => {
        if (!window.matchMedia('(max-width: 1024px)').matches) return;
        const head = e.target.closest('.rw-exam.is-compact [data-rw-accordion-trigger]');
        if (!head) return;
        const card = head.closest('.rw-exam');
        if (!card) return;
        const expanded = card.classList.toggle('is-expanded');
        const chev = card.querySelector('.pm-rw-chevron');
        chev?.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    });
</script>
@endsection
