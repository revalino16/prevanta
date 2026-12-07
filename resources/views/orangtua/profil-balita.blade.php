@extends('orangtua.layouts.orangtua')

@section('title', 'Profil ' . $balita->nama . ' — Prevanta')

@section('content')

<main class="content kms-page">
    <div class="kms-heading">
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

    {{-- 1. CARD PROFIL ANAK --}}
    <section class="child-profile-card" aria-labelledby="child-name">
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

    {{-- 2. CARD PENGUKURAN TERBARU (DI ATAS GRAFIK, TANPA TOMBOL TAB DI ATASNYA) --}}
    <section
        id="riwayat-pengukuran"
        class="measurement-history"
        aria-label="Pengukuran terbaru antropometri"
    >
        @forelse ($measurementHistory->take(1) as $measurement)
            <article class="measurement-card measurement-card-danger">
                <div class="measurement-head">
                    <div class="measurement-title-wrap">
                        <span class="measurement-icon"><i class="fa-solid fa-ruler-horizontal"></i></span>
                        <div>
                            <h2>Pengukuran Terbaru</h2>
                            <p>Tanggal pemeriksaan: {{ $measurement['date'] }}</p>
                        </div>
                    </div>

                    <div class="measurement-head-actions">
                        <span class="measurement-verification measurement-verification-{{ $measurement['verificationTone'] }}">
                            <i class="fa-solid {{ $measurement['verificationTone'] === 'verified' ? 'fa-circle-check' : 'fa-clock' }}"></i>
                            {{ $measurement['verificationLabel'] }}
                        </span>

                        <a
                            href="{{ route('orangtua.riwayat', ['anak' => $balita->id]) }}"
                            class="measurement-history-btn"
                        >
                            <span>Lihat Riwayat Pengukuran</span>
                            <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </div>
                </div>

                <div class="measurement-grid">
                    <div class="measurement-metric metric-highlight metric-highlight-danger">
                        <div class="metric-label-row">
                            <span>TINGGI BADAN (TB)</span>
                            <i class="fa-solid fa-arrows-up-down"></i>
                        </div>
                        <div class="metric-value">{{ $measurement['height'] }} <small>cm</small></div>
                        <div class="metric-meta">
                            <span>Z-Score TB/U</span>
                            <strong class="metric-zscore-red">{{ $measurement['zScore'] }}{{ $measurement['zScore'] !== '—' ? ' SD' : '' }}</strong>
                        </div>
                        <span class="metric-badge metric-badge-danger">{{ $measurement['status'] }}</span>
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
            </article>
        @empty
            <div class="measurement-empty">
                <span><i class="fa-solid fa-chart-line"></i></span>
                <h2>Belum ada riwayat pengukuran</h2>
                <p>Data antropometri anak akan tampil di sini setelah pemeriksaan pertama dicatat.</p>
            </div>
        @endforelse
    </section>

    {{-- 3. GRAFIK PERTUMBUHAN BALITA (KMS DIGITAL) --}}
    <section class="growth-card" aria-labelledby="growth-title">
        <div class="growth-card-head">
            <div>
                <h2 id="growth-title">
                    <i class="fa-solid fa-arrow-trend-up"></i>
                    Grafik Pertumbuhan Balita (KMS Digital)
                </h2>
                <p>Bandingkan tren tinggi, berat, dan proporsi tubuh berdasarkan data pengukuran yang tersimpan.</p>
            </div>

            <div class="metric-tabs" role="tablist" aria-label="Indikator pertumbuhan">
                @foreach ($growthCharts as $chartKey => $chart)
                    <button
                        type="button"
                        class="metric-tab {{ $chartKey === 'tb-u' ? 'is-active' : '' }}"
                        role="tab"
                        aria-selected="{{ $chartKey === 'tb-u' ? 'true' : 'false' }}"
                        data-chart-target="{{ $chartKey }}"
                    >
                        {{ $chart['label'] }}
                        <span>({{ $chart['subLabel'] }})</span>
                    </button>
                @endforeach
            </div>
        </div>

        @foreach ($growthCharts as $chartKey => $chart)
            @include('kader.partials.growth-chart', [
                'chartKey' => $chartKey,
                'chart' => $chart,
            ])
        @endforeach
    </section>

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
});
</script>
@endpush
