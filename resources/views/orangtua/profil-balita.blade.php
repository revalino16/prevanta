@extends('orangtua.layouts.orangtua')

@section('title', 'Profil ' . $balita->nama . ' — Prevanta')

@section('content')

<main class="content kms-page kms-page-orangtua">
    @php
        $nameWords = array_values(array_filter(preg_split('/\s+/', trim((string) $balita->nama)) ?: []));
        $childInitials = count($nameWords) >= 2
            ? strtoupper(mb_substr($nameWords[0], 0, 1).mb_substr($nameWords[1], 0, 1))
            : strtoupper(mb_substr((string) ($nameWords[0] ?? 'B'), 0, 1));
        $hasChildPhoto = filled($balita->foto_profil);
        $isBoy = strtoupper((string) $balita->jenis_kelamin) === 'L';
        $latestTone = $latestMeasurement['tone'] ?? 'neutral';
        $latestStatusText = $latestMeasurement['status'] ?? 'Belum ada data';
        $oneLineStatusCopy = match ($latestTone) {
            'danger' => 'Perlu Perhatian & Pemantauan Khusus',
            'success' => 'Tumbuh Normal di Jalur Hijau',
            'warning' => 'Status: '.$latestStatusText.' (Perlu Pemantauan)',
            default => 'Belum ada data pengukuran terverifikasi',
        };
    @endphp

    {{-- MOBILE BREADCRUMB & HEADER (<= 1024px, Selaras KmsScreen prevanta_mobile) --}}
    <div class="pm-kms-top web-mobile-only">
        <div class="pm-kms-breadcrumb">
            <a href="{{ route('orangtua.anakku') }}" class="pm-kms-back-btn" aria-label="Kembali ke Dashboard Anakku">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
            </a>
            <div class="pm-kms-crumb-trail">
                <a href="{{ route('orangtua.anakku') }}" class="pm-kms-crumb-parent">Dashboard</a>
                <span class="pm-kms-crumb-sep" aria-hidden="true">/</span>
                <span class="pm-kms-crumb-current">Profil &amp; KMS Balita</span>
            </div>
        </div>

        <div class="pm-kms-ortu-heading">
            <h1>Profil Balita</h1>
            <p>Tumbuh kembang anak &amp; riwayat Posyandu</p>
        </div>
    </div>

    {{-- DESKTOP HEADING (>= 1025px, 100% Tetap Asli) --}}
    <div class="kms-heading web-desktop-only">
        <div>
            <a href="{{ route('orangtua.anakku') }}" class="kms-back-link">
                <i class="fa-solid fa-arrow-left"></i>
                Kembali ke Daftar Anakku
            </a>

            <h1>Profil Anak</h1>
            <p>Informasi dan perkembangan tumbuh kembang anak</p>
        </div>

        {{-- Tombol "Catat Pengukuran" sudah dihapus untuk orang tua (Read Only) --}}
    </div>

    {{-- MOBILE PASPOR KESEHATAN BALITA (<= 1024px, Selaras KmsProfileCard prevanta_mobile) --}}
    <section class="pm-kms-passport web-mobile-only" aria-label="Ringkasan Profil Balita">
        <div class="pm-passport-head">
            <div class="pm-passport-avatar-wrap">
                <div class="pm-passport-avatar">
                    @if ($hasChildPhoto)
                        <img src="{{ asset($balita->foto_profil) }}" alt="Foto {{ $balita->nama }}">
                    @else
                        <span>{{ $childInitials }}</span>
                    @endif
                </div>
                <span
                    class="pm-passport-gender {{ $isBoy ? 'is-boy' : 'is-girl' }}"
                    aria-label="{{ $isBoy ? 'Laki-laki' : 'Perempuan' }}"
                >
                    {{ $isBoy ? 'L' : 'P' }}
                </span>
            </div>

            <div class="pm-passport-ident">
                <h2 class="pm-passport-name">{{ $balita->nama }}</h2>
                <div class="pm-passport-sub">
                    <span class="pm-passport-code">ID Balita: {{ $childCode }}</span>
                    <span class="pm-passport-age">&bull; {{ $currentAgeLabel }}</span>
                </div>
                <div class="pm-passport-status-row">
                    @if ($latestMeasurement)
                        <span class="pm-status-chip pm-status-chip--{{ $latestTone }}">
                            <i class="fa-solid {{ $latestTone === 'danger' ? 'fa-triangle-exclamation' : ($latestTone === 'success' ? 'fa-circle-check' : 'fa-circle-info') }}" aria-hidden="true"></i>
                            <span>
                                {{ $latestMeasurement['status'] }}@if ($latestMeasurement['zScore'] !== '—') ({{ $latestMeasurement['zScore'] }} SD)@endif
                            </span>
                        </span>
                    @else
                        <span class="pm-status-chip pm-status-chip--neutral">
                            <i class="fa-regular fa-clock" aria-hidden="true"></i>
                            <span>Belum ada pengukuran</span>
                        </span>
                    @endif
                </div>
            </div>
        </div>

        <hr class="pm-passport-divider">

        <div class="pm-vitals-grid">
            <div class="pm-vital-tile">
                <span class="pm-vital-label">Tinggi (TB)</span>
                <div class="pm-vital-val">
                    <strong>{{ $latestMeasurement['height'] ?? '-' }}</strong>
                    <small>cm</small>
                </div>
            </div>
            <div class="pm-vital-tile">
                <span class="pm-vital-label">Berat (BB)</span>
                <div class="pm-vital-val">
                    <strong>{{ $latestMeasurement['weight'] ?? '-' }}</strong>
                    <small>kg</small>
                </div>
            </div>
            <div class="pm-vital-tile">
                <span class="pm-vital-label">LiLA</span>
                <div class="pm-vital-val">
                    <strong>{{ $latestMeasurement['armCircumference'] ?? '-' }}</strong>
                    <small>cm</small>
                </div>
            </div>
        </div>

        <hr class="pm-passport-divider">

        <div class="pm-bio-grid">
            <div class="pm-bio-field">
                <span class="pm-bio-label">NIK</span>
                <strong class="pm-bio-value">{{ $balita->nik ?: '-' }}</strong>
            </div>
            <div class="pm-bio-field">
                <span class="pm-bio-label">Tgl Lahir &amp; Usia</span>
                <strong class="pm-bio-value">{{ $birthDateLabel }} ({{ $currentAgeLabel }})</strong>
            </div>
            <div class="pm-bio-field">
                <span class="pm-bio-label">Nama Orang Tua</span>
                <strong class="pm-bio-value">{{ $balita->orangTua?->user?->nama ?? 'Belum tersedia' }}</strong>
            </div>
            <div class="pm-bio-field">
                <span class="pm-bio-label">Domisili</span>
                <strong class="pm-bio-value">{{ $balita->alamat ?: 'Belum tersedia' }}</strong>
            </div>
        </div>

        <div class="pm-followup-box pm-followup-box--{{ $latestTone }}">
            <i class="fa-solid fa-clipboard-list" aria-hidden="true"></i>
            <div>
                <strong>Status Tindak Lanjut:</strong>
                <span>{{ $latestMeasurement['followUp'] ?? 'Lakukan pengukuran pertama untuk memulai pemantauan' }}</span>
            </div>
        </div>
    </section>

    {{-- 1. CARD PROFIL ANAK (Desktop >= 1025px, 100% Tetap Asli) --}}
    <section class="child-profile-card web-desktop-only" aria-labelledby="child-name">
        <div class="child-photo-wrap">
            <img
                src="{{ $balita->foto_profil ? asset($balita->foto_profil) : $balita->foto_profil_url }}"
                alt="Foto {{ $balita->nama }}"
                class="child-photo"
            >
            <span class="child-gender child-gender-{{ strtolower($balita->jenis_kelamin) }}">
                <i class="fa-solid {{ $balita->jenis_kelamin === 'L' ? 'fa-mars' : 'fa-venus' }}"></i>
                {{ $balita->jenis_kelamin }}
            </span>
        </div>

        <div class="child-profile-content">
            <h2 id="child-name">{{ $balita->nama }}</h2>

            <div class="child-details-grid">
                <div class="child-detail">
                    <span class="child-detail-label">Nomor Induk Kependudukan (NIK)</span>
                    <strong>{{ $balita->nik }}</strong>
                </div>

                <div class="child-detail">
                    <span class="child-detail-label">Tanggal Lahir &amp; Usia</span>
                    <strong>{{ $birthDateLabel }} <span>({{ $currentAgeLabel }})</span></strong>
                </div>

                <div class="child-detail child-detail-address">
                    <span class="child-detail-label">Wilayah Domisili</span>
                    <strong>{{ $balita->alamat ?: 'Belum tersedia' }}</strong>
                </div>

                <div class="child-detail">
                    <span class="child-detail-label">ID Balita</span>
                    <strong>{{ $childCode }}</strong>
                </div>

                <div class="child-detail">
                    <span class="child-detail-label">Orang Tua / Wali Balita</span>
                    <strong>{{ $balita->orangTua?->user?->nama ?? 'Belum tersedia' }}</strong>
                </div>

                <div class="child-detail child-status-detail">
                    @if ($latestMeasurement)
                        <span class="growth-status growth-status-{{ $latestMeasurement['tone'] }}">
                            <i class="fa-solid {{ $latestMeasurement['tone'] === 'danger' ? 'fa-triangle-exclamation' : 'fa-chart-line' }}"></i>
                            {{ $latestMeasurement['status'] }}
                            @if ($latestMeasurement['zScore'] !== '—')
                                ({{ $latestMeasurement['zScore'] }} SD)
                            @endif
                        </span>
                    @else
                        <span class="growth-status growth-status-neutral">
                            <i class="fa-regular fa-clock"></i>
                            Belum ada pengukuran
                        </span>
                    @endif
                </div>
            </div>

            <div class="follow-up follow-up-danger">
                <i class="fa-solid fa-circle-exclamation"></i>
                <strong>Status Tindak Lanjut:</strong>
                <span>{{ $latestMeasurement['followUp'] ?? 'Lakukan pengukuran pertama untuk memulai pemantauan' }}</span>
            </div>
        </div>
    </section>

    {{-- 2. GRAFIK PERTUMBUHAN BALITA (KMS DIGITAL) --}}
    <section class="growth-card" aria-labelledby="growth-title">
        <div class="growth-card-head">
            <div class="growth-head-title-row">
                <div>
                    <h2 id="growth-title">
                        <i class="fa-solid fa-arrow-trend-up web-desktop-only"></i>
                        <span class="web-desktop-only">Grafik Pertumbuhan Balita (KMS Digital)</span>
                        <span class="web-mobile-only">Grafik Pertumbuhan (KMS)</span>
                    </h2>
                    <p class="web-desktop-only">Bandingkan tren tinggi, berat, dan proporsi tubuh berdasarkan data pengukuran yang tersimpan.</p>
                </div>

                <button
                    type="button"
                    class="pm-kms-fullscreen-btn web-mobile-only"
                    data-kms-fullscreen-open
                    aria-label="Perbesar grafik pertumbuhan KMS"
                >
                    <i class="fa-solid fa-expand" aria-hidden="true"></i>
                    <span>Perbesar</span>
                </button>
            </div>

            <div class="metric-tabs" role="tablist" aria-label="Indikator pertumbuhan">
                @foreach ($growthCharts as $chartKey => $chart)
                    @php
                        $shortChartLabel = match ($chartKey) {
                            'tb-u' => 'Tinggi (TB)',
                            'bb-u' => 'Berat (BB)',
                            'bb-tb' => 'Gizi (BB/TB)',
                            default => $chart['label'],
                        };
                    @endphp
                    <button
                        type="button"
                        class="metric-tab {{ $chartKey === 'tb-u' ? 'is-active' : '' }}"
                        role="tab"
                        aria-selected="{{ $chartKey === 'tb-u' ? 'true' : 'false' }}"
                        data-chart-target="{{ $chartKey }}"
                    >
                        <span class="pm-tab-desktop">
                            {{ $chart['label'] }}
                            <span>({{ $chart['subLabel'] }})</span>
                        </span>
                        <span class="pm-tab-mobile">{{ $shortChartLabel }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <div class="pm-kms-status-pill pm-kms-status-pill--{{ $latestTone }} web-mobile-only">
            <i class="fa-solid {{ $latestTone === 'danger' ? 'fa-triangle-exclamation' : ($latestTone === 'success' ? 'fa-circle-check' : 'fa-circle-info') }}" aria-hidden="true"></i>
            <span>{{ $oneLineStatusCopy }}</span>
        </div>

        @foreach ($growthCharts as $chartKey => $chart)
            @include('kader.partials.growth-chart', [
                'chartKey' => $chartKey,
                'chart' => $chart,
            ])
        @endforeach
    </section>

    @php
        $activeTab = $activeHistoryTab ?? (request()->query('tab') === 'immunization-vitamin' ? 'immunization-vitamin' : 'anthropometry');
        $measurementTotal = method_exists($measurementHistory, 'total') ? $measurementHistory->total() : $measurementHistory->count();
        $healthTotal = method_exists($healthHistory, 'total') ? $healthHistory->total() : $healthHistory->count();
        $isMeasurementFirstPage = !method_exists($measurementHistory, 'currentPage') || $measurementHistory->currentPage() === 1;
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

    {{-- 3. RIWAYAT PENGUKURAN & IMUNISASI TERPAGINASI (5/Halaman selaras prevanta_mobile) --}}
    <div class="pm-ortu-riwayat-wrap">
        <div class="pm-riwayat-heading web-mobile-only">
            <span class="pm-riwayat-accent" aria-hidden="true"></span>
            <h3>Riwayat</h3>
        </div>

        <div class="history-tabs" role="tablist" aria-label="Jenis riwayat pemeriksaan">
            <button
                type="button"
                class="history-tab {{ $activeTab === 'anthropometry' ? 'is-active' : '' }}"
                role="tab"
                aria-selected="{{ $activeTab === 'anthropometry' ? 'true' : 'false' }}"
                data-history-target="anthropometry"
            >
                <i class="fa-solid fa-chart-column web-desktop-only"></i>
                <span class="web-desktop-only">Pengukuran Antropometri ({{ $measurementTotal }})</span>
                <span class="web-mobile-only">Timbangan ({{ $measurementTotal }})</span>
            </button>
            <button
                type="button"
                class="history-tab {{ $activeTab === 'immunization-vitamin' ? 'is-active' : '' }}"
                role="tab"
                aria-selected="{{ $activeTab === 'immunization-vitamin' ? 'true' : 'false' }}"
                data-history-target="immunization-vitamin"
            >
                <i class="fa-solid fa-syringe web-desktop-only"></i>
                <span class="web-desktop-only">Imunisasi &amp; Vitamin ({{ $healthTotal }})</span>
                <span class="web-mobile-only">Imunisasi &amp; Vit ({{ $healthTotal }})</span>
            </button>
        </div>

        <section
            id="riwayat-pengukuran"
            class="measurement-history history-panel"
            data-history-panel="anthropometry"
            aria-label="Riwayat pengukuran antropometri"
            @if ($activeTab !== 'anthropometry') hidden @endif
        >
            @forelse ($measurementHistory as $measurement)
                @php
                    $isLatestCard = $isMeasurementFirstPage && $loop->first;
                    $altSlate = ($loop->index % 2 === 1);
                @endphp
                <article class="measurement-card measurement-card-{{ $measurement['tone'] }} {{ $isLatestCard ? 'is-latest is-expanded' : 'is-compact' }}">
                    <div class="measurement-head" data-kms-accordion-trigger>
                        <div class="measurement-title-wrap">
                            <span class="measurement-icon web-desktop-only"><i class="fa-solid fa-ruler-horizontal"></i></span>

                            @if ($isLatestCard)
                                <span class="pm-kms-age-latest web-mobile-only" aria-hidden="true">
                                    <i class="fa-regular fa-calendar-check"></i>
                                </span>
                            @else
                                <span class="pm-kms-age-box {{ $altSlate ? 'is-alt' : '' }} web-mobile-only" aria-hidden="true">
                                    <strong>{{ $measurement['ageMonths'] ?? '-' }}</strong>
                                    <small>Bln</small>
                                </span>
                            @endif

                            <div>
                                <div class="pm-kms-card-title-row">
                                    <h2>{{ $isLatestCard ? 'Pengukuran Terbaru' : 'Pemeriksaan Usia ' . $measurement['age'] }}</h2>
                                    @if ($isLatestCard)
                                        <span class="pm-kms-latest-pill web-mobile-only">Terbaru</span>
                                    @endif
                                </div>
                                <p>Tanggal pemeriksaan: {{ $measurement['date'] }}</p>
                            </div>
                        </div>

                        @if (! $isLatestCard)
                            <button
                                type="button"
                                class="pm-kms-card-chevron web-mobile-only"
                                aria-label="Buka atau tutup detail pengukuran"
                                aria-expanded="false"
                            >
                                <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                            </button>
                        @endif

                        <div class="measurement-head-actions web-desktop-only">
                            <span class="measurement-verification measurement-verification-{{ $measurement['verificationTone'] }}">
                                <i class="fa-solid {{ $measurement['verificationTone'] === 'verified' ? 'fa-circle-check' : 'fa-clock' }}"></i>
                                {{ $measurement['verificationLabel'] }}
                            </span>

                            @if ($isLatestCard)
                                <a
                                    href="{{ route('orangtua.riwayat', ['anak' => $balita->id]) }}"
                                    class="measurement-history-btn"
                                >
                                    <span>Lihat Riwayat Pengukuran</span>
                                    <i class="fa-solid fa-arrow-right"></i>
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="measurement-card-body">
                        <div class="pm-kms-verif-bar {{ $measurement['verificationTone'] !== 'verified' ? 'is-pending' : '' }} web-mobile-only">
                            <i class="fa-solid {{ $measurement['verificationTone'] === 'verified' ? 'fa-circle-check' : 'fa-clock' }}" aria-hidden="true"></i>
                            <span>{{ $measurement['verificationLabel'] }}</span>
                        </div>

                        <div class="measurement-grid">
                            <div class="measurement-metric metric-highlight metric-highlight-{{ $measurement['tone'] }}">
                                <div class="metric-label-row">
                                    <span>TINGGI BADAN (TB)</span>
                                    <i class="fa-solid fa-arrows-up-down"></i>
                                </div>
                                <div class="metric-value">{{ $measurement['height'] }} <small>cm</small></div>
                                <div class="metric-meta">
                                    <span>Z-Score TB/U</span>
                                    <strong class="{{ $measurement['tone'] === 'danger' ? 'metric-zscore-red' : '' }}">{{ $measurement['zScore'] }}{{ $measurement['zScore'] !== '—' ? ' SD' : '' }}</strong>
                                </div>
                                <span class="metric-badge metric-badge-{{ $measurement['tone'] }}">{{ $measurement['status'] }}</span>
                            </div>

                            <div class="measurement-metric">
                                <div class="metric-label-row">
                                    <span>BERAT BADAN (BB)</span>
                                    <i class="fa-solid fa-scale-balanced metric-icon-green"></i>
                                </div>
                                <div class="metric-value">{{ $measurement['weight'] }} <small>kg</small></div>
                                <div class="metric-meta metric-meta-stack">
                                    <span>Hasil pengukuran</span>
                                    <strong>{{ $measurement['weight'] === '—' ? 'Belum dicatat' : 'Tercatat' }}</strong>
                                </div>
                            </div>

                            <div class="measurement-metric">
                                <div class="metric-label-row">
                                    <span>LINGKAR LENGAN (LiLA)</span>
                                    <i class="fa-solid fa-up-right-and-down-left-from-center"></i>
                                </div>
                                <div class="metric-value">{{ $measurement['armCircumference'] }} <small>cm</small></div>
                                <div class="metric-meta metric-meta-stack">
                                    <span>Hasil pengukuran</span>
                                    <strong>{{ $measurement['armCircumference'] === '—' ? 'Belum dicatat' : 'Tercatat' }}</strong>
                                </div>
                            </div>

                            <div class="measurement-metric">
                                <div class="metric-label-row">
                                    <span>LINGKAR KEPALA (LK)</span>
                                    <i class="fa-regular fa-face-smile metric-icon-green"></i>
                                </div>
                                <div class="metric-value">{{ $measurement['headCircumference'] }} <small>cm</small></div>
                                <div class="metric-meta metric-meta-stack">
                                    <span>Tindak lanjut</span>
                                    <strong>{{ $measurement['followUp'] }}</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </article>
            @empty
                <div class="measurement-empty">
                    <span><i class="fa-solid fa-chart-line"></i></span>
                    <h2>Belum ada riwayat pengukuran</h2>
                    <p>Data antropometri anak akan tampil di sini setelah pemeriksaan pertama dicatat.</p>
                </div>
            @endforelse

            @if (method_exists($measurementHistory, 'total') && $measurementHistory->total() > 0)
                @php
                    $mCur = $measurementHistory->currentPage();
                    $mLast = $measurementHistory->lastPage();
                    $mTokens = $buildPageTokens($mCur, $mLast);
                @endphp
                <div class="pm-pagination-wrap">
                    <p class="pm-pagination-summary">
                        Menampilkan {{ $measurementHistory->firstItem() ?? 0 }}&ndash;{{ $measurementHistory->lastItem() ?? 0 }} dari {{ $measurementHistory->total() }} pengukuran &bull; Hal {{ $mCur }}/{{ $mLast }}
                    </p>

                    @if ($mLast > 1)
                        <nav class="pm-pagination-bar" aria-label="Navigasi halaman riwayat pengukuran">
                            <a
                                href="{{ $measurementHistory->previousPageUrl() ?: '#' }}"
                                class="pm-page-btn is-nav {{ $measurementHistory->onFirstPage() ? 'is-disabled' : '' }}"
                                aria-label="Halaman sebelumnya"
                            >
                                <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                            </a>

                            @foreach ($mTokens as $tok)
                                @if ($tok === null)
                                    <span class="pm-page-ellipsis" aria-hidden="true">&hellip;</span>
                                @elseif ($tok === $mCur)
                                    <span class="pm-page-btn is-active" aria-current="page">{{ $tok }}</span>
                                @else
                                    <a href="{{ $measurementHistory->url($tok) }}" class="pm-page-btn">{{ $tok }}</a>
                                @endif
                            @endforeach

                            <a
                                href="{{ $measurementHistory->nextPageUrl() ?: '#' }}"
                                class="pm-page-btn is-nav {{ $mCur >= $mLast ? 'is-disabled' : '' }}"
                                aria-label="Halaman berikutnya"
                            >
                                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                            </a>
                        </nav>
                    @endif
                </div>
            @endif
        </section>

        <section
            id="riwayat-layanan"
            class="health-history history-panel"
            data-history-panel="immunization-vitamin"
            aria-label="Riwayat imunisasi dan vitamin"
            @if ($activeTab !== 'immunization-vitamin') hidden @endif
        >
            @include('kader.partials.health-history', [
                'healthHistory' => $healthHistory,
                'healthLastUpdated' => $healthLastUpdated,
            ])
        </section>
    </div>

    {{-- 4. CATATAN PENYULUHAN & PENDAMPINGAN BALITA (DI BAWAH GRAFIK SESUAI FIGMA) --}}
    <section class="counseling-card" aria-labelledby="counseling-title">
        <div class="counseling-card-head">
            <span class="counseling-icon" aria-hidden="true">
                <i class="fa-solid fa-user-nurse"></i>
            </span>
            <div class="counseling-head-text">
                <h2 id="counseling-title">Catatan Penyuluhan &amp; Pendampingan Balita</h2>
                <p>Log konseling gizi, kepatuhan PMT, dan catatan pemantauan berkala oleh Bidan Desa dan Kader Posyandu.</p>
            </div>
        </div>

        <div class="counseling-content">
            @if (!empty($latestMeasurement['counselingNote']))
                <p class="counseling-note-text">
                    {{ $latestMeasurement['counselingNote'] }}
                </p>

                <div class="counseling-meta">
                    <div class="counseling-authors">
                        <span>Konselor: <strong>{{ $latestMeasurement['counselor'] ?? 'Bidan Desa' }}</strong></span>
                        <span class="counseling-sep" aria-hidden="true">&bull;</span>
                        <span>Pendamping: <strong>{{ $latestMeasurement['companion'] ?? 'Kader Posyandu' }}</strong></span>
                    </div>

                    <span class="counseling-badge">
                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i> Tercatat di Kohort Posyandu
                    </span>
                </div>
            @else
                <p class="counseling-empty-text">
                    Belum ada catatan penyuluhan atau pendampingan yang dicatat pada pemeriksaan terakhir.
                </p>
            @endif
        </div>
    </section>

    {{-- FULLSCREEN KMS CHART MODAL (Mobile & Tablet <= 1024px) --}}
    <div
        id="pmKmsFullscreenModal"
        class="pm-kms-fs-backdrop"
        role="dialog"
        aria-modal="true"
        aria-labelledby="pm-kms-fs-title"
        hidden
    >
        <div class="pm-kms-fs-sheet">
            <div class="pm-kms-fs-head">
                <div class="pm-kms-fs-title-wrap">
                    <span class="pm-kms-fs-eyebrow">{{ $balita->nama }}</span>
                    <h3 id="pm-kms-fs-title" class="pm-kms-fs-title">Grafik Pertumbuhan (KMS)</h3>
                </div>
                <button
                    type="button"
                    class="pm-kms-fs-close"
                    data-kms-fullscreen-close
                    aria-label="Tutup tampilan layar penuh"
                >
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
            <div class="pm-kms-fs-hint">
                <i class="fa-solid fa-arrows-left-right" aria-hidden="true"></i>
                <span>Geser grafik ke samping untuk melihat detail kurva penuh</span>
            </div>
            <div id="pmKmsFullscreenBody" class="pm-kms-fs-body"></div>
        </div>
    </div>
</main>

@endsection

@push('styles')
    {{-- Memakai css dari styling kader karena strukturnya sama persis --}}
    @vite('resources/css/kader/profil-balita.css')
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const page = document.querySelector('.kms-page');

    if (!page) {
        return;
    }

    const activateTab = function (buttons, panels, targetAttribute, panelAttribute, target) {
        buttons.forEach(function (button) {
            const isActive = button.dataset[targetAttribute] === target;

            button.classList.toggle('is-active', isActive);
            button.setAttribute('aria-selected', isActive ? 'true' : 'false');
        });

        panels.forEach(function (panel) {
            panel.hidden = panel.dataset[panelAttribute] !== target;
        });
    };

    const chartButtons = Array.from(page.querySelectorAll('[data-chart-target]'));
    const chartPanels = Array.from(page.querySelectorAll('[data-chart-panel]'));

    chartButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            activateTab(chartButtons, chartPanels, 'chartTarget', 'chartPanel', button.dataset.chartTarget);
        });
    });

    const historyButtons = Array.from(page.querySelectorAll('[data-history-target]'));
    const historyPanels = Array.from(page.querySelectorAll('[data-history-panel]'));

    historyButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            activateTab(historyButtons, historyPanels, 'historyTarget', 'historyPanel', button.dataset.historyTarget);
        });
    });

    // Accordion pengukuran terdahulu di Mobile & Tablet (<= 1024px)
    document.addEventListener('click', function (e) {
        if (!window.matchMedia('(max-width: 1024px)').matches) return;
        const head = e.target.closest('.measurement-card.is-compact [data-kms-accordion-trigger]');
        if (!head) return;
        const card = head.closest('.measurement-card');
        if (!card) return;
        const expanded = card.classList.toggle('is-expanded');
        const chev = card.querySelector('.pm-kms-card-chevron');
        chev?.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    });
});
</script>
@endpush
