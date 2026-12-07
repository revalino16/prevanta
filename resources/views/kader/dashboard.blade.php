@extends('kader.layouts.kader')

@section('title', 'Dashboard Kader — Prevanta')

@push('styles')
    @vite('resources/css/kader/dashboard.css')
@endpush

@section('content')

<main class="content">

    {{-- HERO BANNER --}}
    <div class="hero-banner">

        <div class="hero-tag">
            <i class="fa-solid fa-circle" style="color:rgba(255,255,255,.6); font-size:7px;"></i>
            POSYANDU MAWAR MELATI &bull; RW 03
        </div>

        <div class="hero-title">
            Selamat Datang, {{ Auth::user()->role === 'bidan' ? 'Bidan' : 'Kader' }}
            @auth
                Ibu {{ Auth::user()->nama }}!
            @else
                Posyandu!
            @endauth
        </div>

        <div class="hero-subtitle">
            Pantau dan kelola pencatatan antropometri serta status gizi balita hari ini
            secara terpadu, presisi, dan tepat sasaran.
        </div>

    </div>


    @php
        $stuntingCount = $pendek + $sangatPendek;
        $sisaBelumHadir = max(0, $totalBalita - $hadirDitimbang);
        $persenHadir = $totalBalita > 0 ? round(($hadirDitimbang / $totalBalita) * 100, 1) : 0.0;
        $isAboveTarget = (float) $prevalensi > 14.0;
        $totalDiukurTriage = $hadirDitimbang > 0 ? $hadirDitimbang : ($giziNormal + $pendek + $sangatPendek);
        $pctNormal = $totalDiukurTriage > 0 ? round(($giziNormal / $totalDiukurTriage) * 100, 1) : 0.0;
        $pctPendek = $totalDiukurTriage > 0 ? round(($pendek / $totalDiukurTriage) * 100, 1) : 0.0;
        $pctSangat = $totalDiukurTriage > 0 ? round(($sangatPendek / $totalDiukurTriage) * 100, 1) : 0.0;
    @endphp

    {{-- ══ MOBILE RINGKASAN LAYANAN & EPIDEMIOLOGI (<= 1024px, Selaras prevanta_mobile) ══ --}}
    <section class="pm-dash-section web-mobile-only" aria-label="Ringkasan Layanan dan Epidemiologi">
        <div class="pm-dash-section-head">
            <h2>Ringkasan Layanan &amp; Epidemiologi</h2>
        </div>

        {{-- 1. PosyanduCoverageHeroCard --}}
        <div class="pm-dash-card">
            <div class="pm-cov-head">
                <div class="pm-cov-title-wrap">
                    <span class="pm-cov-icon" aria-hidden="true">
                        <i class="fa-solid fa-clipboard-check"></i>
                    </span>
                    <span class="pm-cov-title">Capaian Layanan Posyandu</span>
                </div>
                <span class="pm-cov-period">Bulan Ini</span>
            </div>

            <div class="pm-cov-grid">
                <div class="pm-cov-col">
                    <span class="pm-cov-label">Hadir Ditimbang</span>
                    <div class="pm-cov-val-row">
                        <strong>{{ $hadirDitimbang }}</strong>
                        <span>/ {{ $totalBalita }} Balita</span>
                    </div>
                    <div class="pm-cov-progress" role="progressbar" aria-valuenow="{{ $persenHadir }}" aria-valuemin="0" aria-valuemax="100">
                        <span style="width: {{ min(100, max(0, $persenHadir)) }}%;"></span>
                    </div>
                    <div class="pm-cov-foot">
                        <strong>{{ str_replace('.', ',', number_format($persenHadir, 1)) }}% Selesai</strong>
                        <span>&bull; Sisa {{ $sisaBelumHadir }}</span>
                    </div>
                </div>

                <div class="pm-cov-divider" aria-hidden="true"></div>

                <div class="pm-cov-col">
                    <span class="pm-cov-label">Prevalensi Stunting</span>
                    <div class="pm-cov-prev {{ $isAboveTarget ? 'is-danger' : 'is-safe' }}">
                        {{ str_replace('.', ',', number_format((float) $prevalensi, 1)) }}%
                    </div>
                    <span class="pm-cov-sub">{{ $stuntingCount }} Balita Terindikasi</span>
                    <span class="pm-cov-target {{ $isAboveTarget ? 'is-danger' : 'is-safe' }}">
                        {{ $isAboveTarget ? 'Di Atas Target (<14%)' : 'Sesuai Target (<14%)' }}
                    </span>
                </div>
            </div>
        </div>

        {{-- 2. EpidemiologyTriagePanel --}}
        <div class="pm-dash-card">
            <div class="pm-triage-head">
                <div class="pm-triage-title-wrap">
                    <i class="fa-solid fa-shield-heart" aria-hidden="true"></i>
                    <span>Distribusi Status Gizi (WHO)</span>
                </div>
                <span class="pm-triage-count">{{ $totalDiukurTriage }} Balita Diukur</span>
            </div>

            <div class="pm-triage-bar" aria-hidden="true">
                @if ($totalDiukurTriage === 0)
                    <span class="pm-triage-seg pm-triage-seg--empty" style="flex: 1;"></span>
                @else
                    @if ($giziNormal > 0)
                        <span class="pm-triage-seg pm-triage-seg--normal" style="flex: {{ max(1, (int) round($pctNormal * 10)) }};"></span>
                    @endif
                    @if ($pendek > 0)
                        <span class="pm-triage-seg pm-triage-seg--pendek" style="flex: {{ max(1, (int) round($pctPendek * 10)) }};"></span>
                    @endif
                    @if ($sangatPendek > 0)
                        <span class="pm-triage-seg pm-triage-seg--sangat" style="flex: {{ max(1, (int) round($pctSangat * 10)) }};"></span>
                    @endif
                @endif
            </div>

            <div class="pm-triage-cols">
                <div class="pm-triage-item">
                    <span class="pm-triage-tag pm-triage-tag--normal">Normal</span>
                    <strong class="pm-triage-num">{{ $giziNormal }}</strong>
                    <span class="pm-triage-pct">{{ str_replace('.', ',', number_format($pctNormal, 1)) }}%</span>
                    <span class="pm-triage-note pm-triage-note--normal">Jalur Hijau KMS</span>
                </div>
                <div class="pm-triage-item">
                    <span class="pm-triage-tag pm-triage-tag--pendek">Pendek</span>
                    <strong class="pm-triage-num">{{ $pendek }}</strong>
                    <span class="pm-triage-pct">{{ str_replace('.', ',', number_format($pctPendek, 1)) }}%</span>
                    <span class="pm-triage-note pm-triage-note--pendek">Perlu Pantau</span>
                </div>
                <div class="pm-triage-item">
                    <span class="pm-triage-tag pm-triage-tag--sangat">Sgt Pendek</span>
                    <strong class="pm-triage-num">{{ $sangatPendek }}</strong>
                    <span class="pm-triage-pct">{{ str_replace('.', ',', number_format($pctSangat, 1)) }}%</span>
                    <span class="pm-triage-note pm-triage-note--sangat">Perlu Rujukan</span>
                </div>
            </div>
        </div>
    </section>

    {{-- ══ STAT CARDS (Desktop >= 1025px, 100% Tetap Asli) ═══════════ --}}
    <div class="stat-grid web-desktop-only">

        {{-- Total Balita --}}
        <div class="stat-card">
            <div class="stat-head">
                <div class="stat-label">Total Balita</div>
                <div class="stat-icon wine">
                    <i class="fa-solid fa-children"></i>
                </div>
            </div>
            <div>
                <div class="stat-value">{{ $totalBalita }}</div>
                <div class="stat-sub">Jiwa terdaftar</div>
            </div>
        </div>

        {{-- Hadir Ditimbang --}}
        <div class="stat-card">
            <div class="stat-head">
                <div class="stat-label">Hadir Ditimbang</div>
                <div class="stat-icon blue">
                    <i class="fa-solid fa-weight-scale"></i>
                </div>
            </div>
            <div>
                <div class="stat-value">{{ $hadirDitimbang }}</div>
                <div class="stat-sub">/ {{ $totalBalita }} Balita bulan ini</div>
            </div>
        </div>

        {{-- Prevalensi Stunting --}}
        <div class="stat-card">
            <div class="stat-head">
                <div class="stat-label">Prevalensi Stunting</div>
                <div class="stat-icon red">
                    <i class="fa-solid fa-chart-line"></i>
                </div>
            </div>
            <div>
                <div class="stat-value highlight">{{ $prevalensi }}%</div>
                <div class="stat-sub">dari balita terukur</div>
            </div>
        </div>

        {{-- Gizi Baik --}}
        <div class="stat-card">
            <div class="stat-head">
                <div class="stat-label">Gizi Baik (Normal)</div>
                <div class="stat-icon green">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
            </div>
            <div>
                <div class="stat-value">{{ $giziNormal }}</div>
                <div class="stat-sub">Balita</div>
            </div>
        </div>

        {{-- Kondisi Pendek --}}
        <div class="stat-card">
            <div class="stat-head">
                <div class="stat-label">Kondisi Pendek</div>
                <div class="stat-icon amber">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
            </div>
            <div>
                <div class="stat-value">{{ $pendek }}</div>
                <div class="stat-sub">Balita</div>
            </div>
        </div>

        {{-- Sangat Pendek --}}
        <div class="stat-card">
            <div class="stat-head">
                <div class="stat-label">Sangat Pendek</div>
                <div class="stat-icon red">
                    <i class="fa-solid fa-circle-exclamation"></i>
                </div>
            </div>
            <div>
                <div class="stat-value">{{ $sangatPendek }}</div>
                <div class="stat-sub">Balita</div>
            </div>
        </div>

    </div>


    {{-- ══ TREN CHART ════════════════════════════════════════════ --}}
    <div class="dash-card">

        <div class="dash-card-head">
            <div>
                <div class="dash-card-eyebrow">
                    <i class="fa-solid fa-shield-halved"></i>
                    ANALISIS LONGITUDINAL POSYANDU
                </div>
                <div class="dash-card-title">Tren Prevalensi Stunting Bulanan</div>
                <div class="dash-card-sub">
                    Monitoring pergerakan persentase balita kategori stunting (TB/U &lt; &minus;2 SD) di Posyandu Mawar Melati
                </div>
            </div>

<a href="{{ route(Auth::user()->role . '.dashboard.export-excel') }}" class="btn-export">
    <i class="fa-solid fa-download"></i>
    Ekspor Data
</a>

        </div>

        <div class="chart-body">

            {{-- Evaluasi kiri --}}
            <div class="chart-eval">

                <div class="chart-eval-title">
                    <i class="fa-solid fa-shield-halved"></i>
                    EVALUASI KINERJA 6 BULAN
                </div>

                @php
                    $firstVal = $trenValues[0] ?? 0;
                    $lastVal  = $trenValues[count($trenValues) - 1] ?? 0;
                    $trendDiff = round($firstVal - $lastVal, 1);
                @endphp

                @if ($trendDiff > 0)
                    <div class="trend-badge good">
                        <i class="fa-solid fa-arrow-trend-down"></i>
                        Tren Membaik
                    </div>
                @elseif ($trendDiff < 0)
                    <div class="trend-badge bad">
                        <i class="fa-solid fa-arrow-trend-up"></i>
                        Tren Memburuk
                    </div>
                @else
                    <div class="trend-badge neutral">
                        <i class="fa-solid fa-minus"></i>
                        Tren Stabil
                    </div>
                @endif

                <div class="chart-eval-desc">
                    @if ($trendDiff > 0)
                        Prevalensi turun konsisten dari
                        <strong>{{ $firstVal }}%</strong>
                        ({{ $trenLabels[0] ?? '-' }}) menjadi
                        <strong>{{ $lastVal }}%</strong>
                        ({{ $trenLabels[count($trenLabels)-1] ?? '-' }}).
                    @elseif ($trendDiff < 0)
                        Prevalensi naik dari
                        <strong>{{ $firstVal }}%</strong>
                        ({{ $trenLabels[0] ?? '-' }}) menjadi
                        <strong>{{ $lastVal }}%</strong>
                        ({{ $trenLabels[count($trenLabels)-1] ?? '-' }}).
                        Perlu tindakan segera.
                    @else
                        Prevalensi tetap stabil di angka
                        <strong>{{ $lastVal }}%</strong>
                        selama 6 bulan terakhir.
                    @endif
                </div>

                <div class="chart-verified">
                    <i class="fa-solid fa-circle-check"></i>
                    Data terverifikasi per {{ now()->isoFormat('D MMM YYYY') }}
                </div>

            </div>

            {{-- Chart kanan --}}
            <div class="chart-wrap">
                <canvas
                    id="trendChart"
                    data-labels="{{ json_encode($trenLabels) }}"
                    data-values="{{ json_encode($trenValues) }}"
                ></canvas>
            </div>

        </div>

    </div>


    {{-- ══ MOBILE AGE GROUP STATUS CARD (<= 1024px, Selaras AgeGroupStatusCard prevanta_mobile) ══ --}}
    @php
        $risikoGolden = $stat023['pendek'] + $stat023['sangat'];
    @endphp
    <div class="pm-dash-card pm-age-card web-mobile-only">
        <div class="pm-age-head">
            <div>
                <span class="pm-age-eyebrow">STATUS BALITA</span>
                <h2 class="pm-age-title">Per Kelompok Usia</h2>
                <p class="pm-age-sub">{{ $totalDiukurHariIni }} dari {{ $totalBalita }} anak sudah diukur hari ini</p>
            </div>
            <span class="pm-age-icon" aria-hidden="true">
                <i class="fa-solid fa-people-group"></i>
            </span>
        </div>

        <div class="pm-age-block">
            <div class="pm-age-block-head">
                <div>
                    <div class="pm-age-block-title">
                        <span>Usia 0 &ndash; 23 Bulan</span>
                        <span class="pm-age-hpk-chip">1000 HPK</span>
                    </div>
                    <p class="pm-age-block-sub">1000 Hari Pertama Kehidupan (Prioritas)</p>
                </div>
                <span class="pm-age-total">{{ $stat023['total'] }} Balita</span>
            </div>
            <div class="pm-age-metrics">
                <div class="pm-age-metric">
                    <span class="pm-age-metric-label"><i class="pm-dot pm-dot--normal"></i>Normal</span>
                    <strong>{{ $stat023['normal'] }}</strong>
                </div>
                <div class="pm-age-metric">
                    <span class="pm-age-metric-label"><i class="pm-dot pm-dot--pendek"></i>Pendek</span>
                    <strong>{{ $stat023['pendek'] }}</strong>
                </div>
                <div class="pm-age-metric">
                    <span class="pm-age-metric-label"><i class="pm-dot pm-dot--sangat"></i>Sgt Pendek</span>
                    <strong>{{ $stat023['sangat'] }}</strong>
                </div>
            </div>
        </div>

        <div class="pm-age-block">
            <div class="pm-age-block-head">
                <div>
                    <div class="pm-age-block-title">
                        <span>Usia 24 &ndash; 59 Bulan</span>
                    </div>
                    <p class="pm-age-block-sub">Balita Usia Prasekolah</p>
                </div>
                <span class="pm-age-total">{{ $stat2459['total'] }} Balita</span>
            </div>
            <div class="pm-age-metrics">
                <div class="pm-age-metric">
                    <span class="pm-age-metric-label"><i class="pm-dot pm-dot--normal"></i>Normal</span>
                    <strong>{{ $stat2459['normal'] }}</strong>
                </div>
                <div class="pm-age-metric">
                    <span class="pm-age-metric-label"><i class="pm-dot pm-dot--pendek"></i>Pendek</span>
                    <strong>{{ $stat2459['pendek'] }}</strong>
                </div>
                <div class="pm-age-metric">
                    <span class="pm-age-metric-label"><i class="pm-dot pm-dot--sangat"></i>Sgt Pendek</span>
                    <strong>{{ $stat2459['sangat'] }}</strong>
                </div>
            </div>
        </div>

        @if ($risikoGolden > 0)
            <div class="pm-age-alert">
                <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                <span>Perhatian: Ada <strong>{{ $risikoGolden }} balita</strong> usia 0&ndash;23 bulan berkategori pendek/sangat pendek yang perlu pendampingan gizi &amp; PMT.</span>
            </div>
        @endif
    </div>

    {{-- ══ TABEL KELOMPOK USIA (Desktop >= 1025px, 100% Tetap Asli) ═══ --}}
    <div class="dash-card web-desktop-only">

        <div class="dash-card-head">
            <div>
                <div class="dash-card-title dash-card-title--with-icon">
                    <i class="fa-solid fa-people-group" aria-hidden="true"></i>
                    <span>Statistik Berdasarkan Kelompok Usia</span>
                </div>
                <div class="dash-card-sub">
                    Klasifikasi status gizi antropometri menurut batas baku TB/U WHO &amp; Permenkes
                </div>
            </div>
            <span class="posko-pill">
                Posko RW 03
            </span>
        </div>

        @php
            $totalNormal = $stat023['normal'] + $stat2459['normal'];
            $totalPendek = $stat023['pendek'] + $stat2459['pendek'];
            $totalSangat = $stat023['sangat']  + $stat2459['sangat'];
            $totalAll    = $stat023['total']   + $stat2459['total'];
        @endphp

        <div class="table-scroll-hint" aria-hidden="true">
            <i class="fa-solid fa-arrows-left-right"></i>
            <span>Geser tabel ke samping untuk melihat seluruh kolom</span>
        </div>

        <div class="usia-table-wrap" tabindex="0" role="region" aria-label="Tabel Statistik Berdasarkan Kelompok Usia">
            <table class="usia-table">
                <thead>
                    <tr>
                        <th>KELOMPOK USIA</th>
                        <th class="col-normal">NORMAL (GIZI BAIK)</th>
                        <th class="col-pendek">PENDEK</th>
                        <th class="col-sangat">SANGAT PENDEK</th>
                        <th class="col-total">TOTAL BALITA</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="row-label">
                                <span class="row-dot wine"></span>
                                0 – 23 Bulan
                                <span class="hpk-chip">1000 HPK</span>
                            </div>
                        </td>
                        <td class="td-normal">{{ $stat023['normal'] }}</td>
                        <td class="td-pendek">{{ $stat023['pendek'] }}</td>
                        <td class="td-sangat">{{ $stat023['sangat'] }}</td>
                        <td class="td-total">{{ $stat023['total'] }}</td>
                    </tr>
                    <tr>
                        <td>
                            <div class="row-label">
                                <span class="row-dot green"></span>
                                24 – 59 Bulan
                            </div>
                        </td>
                        <td class="td-normal">{{ $stat2459['normal'] }}</td>
                        <td class="td-pendek">{{ $stat2459['pendek'] }}</td>
                        <td class="td-sangat">{{ $stat2459['sangat'] }}</td>
                        <td class="td-total">{{ $stat2459['total'] }}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <td><strong>TOTAL DIUKUR HARI INI</strong></td>
                        <td class="td-normal">{{ $totalNormal }} Anak</td>
                        <td class="td-pendek">{{ $totalPendek }} Anak</td>
                        <td class="td-sangat">{{ $totalSangat }} Anak</td>
                        <td class="td-total">{{ $totalDiukurHariIni }} / {{ $totalBalita }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        @if ($stat023['sangat'] > 0 || $stat023['pendek'] > 0)
            <div class="alert-hpk">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span>
                    <strong>Fokus Periode Emas (1000 HPK):</strong>
                    Terdapat {{ $stat023['sangat'] + $stat023['pendek'] }} balita usia di bawah 2 tahun
                    dengan status indikasi stunting yang membutuhkan pendampingan konseling
                    ASI eksklusif &amp; PMT Protein Hewani harian.
                </span>
            </div>
        @endif

    </div>


    {{-- ══ FOOTER ════════════════════════════════════════════════ --}}
    <div class="dash-footer">
        <span>
            &copy; {{ date('Y') }} Prevanta &mdash; Sistem Integrasi Pencatatan Stunting Posyandu Generasi Emas Indonesia.
        </span>
        <span>Versi Sistem Kader 2.4 &bull; Desa Sukamaju</span>
    </div>

</main>

@endsection

@push('scripts')
@vite('resources/js/kader/dashboard-chart.js')
@endpush
