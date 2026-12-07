{{-- PARTIAL: FILTER + DAFTAR BALITA + PAGINATION --}}
<div id="monitoring-container">
    {{-- FILTER PANEL --}}
    <form method="GET" action="{{ request()->url() }}" id="filterForm">
        <div class="filter-panel">

            <div class="filter-row">

                <div class="tabs" id="tabs">

                    <a href="{{ request()->fullUrlWithQuery(['status' => null, 'page' => 1]) }}"
                        class="tab {{ $status === '' ? 'active' : '' }}"
                        data-status="">
                        Semua Status ({{ $totalBalita }})
                    </a>

                    <a href="{{ request()->fullUrlWithQuery(['status' => 'success', 'page' => 1]) }}"
                        class="tab {{ $status === 'success' ? 'active' : '' }}"
                        data-status="success">
                        Normal ({{ $countNormal }})
                    </a>

                    <a href="{{ request()->fullUrlWithQuery(['status' => 'warning', 'page' => 1]) }}"
                        class="tab {{ $status === 'warning' ? 'active' : '' }}"
                        data-status="warning">
                        Pendek ({{ $countPendek }})
                    </a>

                    <a href="{{ request()->fullUrlWithQuery(['status' => 'danger', 'page' => 1]) }}"
                        class="tab {{ $status === 'danger' ? 'active' : '' }}"
                        data-status="danger">
                        Sangat Pendek ({{ $countSangatPendek }})
                    </a>

                </div>

                <a href="{{ request()->url() }}" class="reset-link" id="resetFilterLink">
                    <i class="fa-solid fa-rotate-left"></i>
                    Reset Filter
                </a>

            </div>


            <div class="search-row">

                <div class="search-box">

                    <i class="fa-solid fa-magnifying-glass"></i>

                    <input type="text" name="search" id="searchInput"
                        value="{{ $search }}"
                        placeholder="Cari nama balita atau NIK..."
                        autocomplete="off">

                </div>


                <select name="gender" id="genderFilter">

                    <option value="" {{ $gender === '' ? 'selected' : '' }}>
                        Semua Gender
                    </option>

                    <option value="L" {{ $gender === 'L' ? 'selected' : '' }}>
                        Laki-laki
                    </option>

                    <option value="P" {{ $gender === 'P' ? 'selected' : '' }}>
                        Perempuan
                    </option>

                </select>

                {{-- Retain tab status filter saat submit search/gender --}}
                @if($status !== '')
                    <input type="hidden" name="status" value="{{ $status }}">
                @endif

            </div>

        </div>
    </form>


    {{-- MONITORING LIST --}}
    <div class="monitoring-panel" style="position: relative;">

        {{-- Loading Overlay --}}
        <div id="monitoring-loading" class="monitoring-loading-overlay" style="display: none;">
            <div class="loading-spinner-box">
                <i class="fa-solid fa-circle-notch fa-spin"></i>
                <span>Memuat data balita...</span>
            </div>
        </div>

        <div class="panel-head">

            <div class="panel-title">
                <i class="fa-regular fa-face-smile"></i>
                Daftar Hasil Pengukuran Antropometri
            </div>

            <span class="panel-count" id="visibleCount">
                Menampilkan {{ $balita->firstItem() ?? 0 }}–{{ $balita->lastItem() ?? 0 }}
                dari {{ $balita->total() }} Balita
            </span>

        </div>


        <div class="balita-list">

            @forelse ($balita as $item)

                @php
                    $pengukuran = $item->latest_pengukuran;
                @endphp

                <div class="balita-row {{ $loop->first ? 'is-expanded' : '' }}" data-name="{{ strtolower($item->nama) }}" data-nik="{{ $item->nik }}"
                    data-gender="{{ $item->jenis_kelamin }}" data-status="{{ $item->status_key }}">

                    {{-- STATUS BAR --}}
                    <span class="row-bar {{ $item->status_key ? 'bar-' . $item->status_key : '' }}"></span>


                    <div class="row-body">

                        {{-- IDENTITAS BALITA --}}
                        <div class="who">

                            <div class="avatar-wrap">

                                <img src="{{ $item->foto_profil ? asset($item->foto_profil) : $item->foto_profil_url }}"
                                    alt="Avatar Balita" class="avatar" style="object-fit: cover;">

                                @if (in_array($item->jenis_kelamin, ['L', 'P']))
                                    <span class="gender-flag flag-{{ $item->jenis_kelamin }}">
                                        {{ $item->jenis_kelamin }}
                                    </span>
                                @endif

                            </div>


                            <div class="who-detail">

                                <div class="who-name">
                                    {{ $item->nama }}
                                </div>

                                <div class="who-nik">
                                    NIK: {{ $item->nik }}
                                </div>

                                <div class="who-meta">

                                    @php
                                        $lahir = \Carbon\Carbon::parse($item->tanggal_lahir);
                                        $now = \Carbon\Carbon::now('Asia/Jakarta');

                                        $diff = $lahir->diff($now);
                                        $tahun = $diff->y;
                                        $bulan = $diff->m;

                                        $usiaTeks = '';
                                        if ($tahun > 0) {
                                            $usiaTeks .= $tahun . ' Tahun ';
                                        }
                                        $usiaTeks .= $bulan . ' Bulan';
                                    @endphp

                                    <span class="age-chip">
                                        <i class="fa-solid fa-cake-candles" style="margin-right: 4px;"></i>
                                        {{ $usiaTeks }}
                                    </span>

                                    <span class="dot-sep">•</span>

                                    <span class="birth-info">
                                        Lahir: {{ $lahir->isoFormat('D MMM YYYY') }}
                                    </span>

                                </div>




                            </div>

                            <button
                                type="button"
                                class="pm-row-chevron web-mobile-only"
                                aria-label="Buka atau tutup detail balita"
                                aria-expanded="{{ $loop->first ? 'true' : 'false' }}"
                            >
                                <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                            </button>

                        </div>


                        {{-- HASIL PENGUKURAN --}}
                        <div class="measure">

                            <div class="m-top">

                                <i class="fa-regular fa-calendar"></i>

                                @if ($pengukuran)
                                    {{ \Carbon\Carbon::parse($pengukuran->tanggal_pengukuran)->translatedFormat('d F Y') }}

                                    <span class="highlight highlight-{{ $item->status_key }}">
                                        {{ $item->highlight_label }}
                                    </span>
                                @else
                                    Belum ada pengukuran
                                @endif

                            </div>


                            <div class="m-vals">

                                {{-- TB / PB --}}
                                <div class="val-item">

                                    <div class="val-label">PB/TB</div>

                                    <div class="val-num {{ $item->status_key ? 'val-' . $item->status_key : '' }}">

                                        {{ $pengukuran->tinggi_badan ?? '-' }}

                                        @if ($pengukuran && $pengukuran->tinggi_badan !== null)
                                            <span class="val-unit">cm</span>
                                        @endif

                                    </div>

                                </div>


                                {{-- BB --}}
                                <div class="val-item">

                                    <div class="val-label">BB</div>

                                    <div class="val-num">

                                        {{ $pengukuran->berat_badan ?? '-' }}

                                        @if ($pengukuran && $pengukuran->berat_badan !== null)
                                            <span class="val-unit">kg</span>
                                        @endif

                                    </div>

                                </div>


                                {{-- LILA --}}
                                <div class="val-item">

                                    <div class="val-label">LILA</div>

                                    <div class="val-num">

                                        {{ $pengukuran->lingkar_lengan_atas ?? '-' }}

                                        @if ($pengukuran && $pengukuran->lingkar_lengan_atas !== null)
                                            <span class="val-unit">cm</span>
                                        @endif

                                    </div>

                                </div>




                            </div>

                            <button
                                type="button"
                                class="pm-row-chevron web-mobile-only"
                                aria-label="Buka atau tutup detail balita"
                                aria-expanded="{{ $loop->first ? 'true' : 'false' }}"
                            >
                                <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                            </button>

                        </div>


                        {{-- STATUS --}}
                        <div class="status-col">

                            @if ($pengukuran)
                                <span class="status-badge status-{{ $item->status_key }}">

                                    @if ($item->status_key === 'danger')
                                        <i class="fa-solid fa-triangle-exclamation"></i>
                                    @elseif ($item->status_key === 'success')
                                        <i class="fa-solid fa-circle-check"></i>
                                    @elseif ($item->status_key === 'warning')
                                        <i class="fa-regular fa-circle-exclamation"></i>
                                    @else
                                        <i class="fa-regular fa-circle-question"></i>
                                    @endif

                                    {{ $pengukuran->status_pertumbuhan ?? '-' }}

                                </span>




                                @if ($pengukuran->z_score ?? null)
                                    <div class="zscore-text">
                                        Z-Score: {{ $pengukuran->z_score }}
                                    </div>
                                @endif
                            @else
                                <span class="status-badge status-empty">
                                    Belum diukur
                                </span>
                            @endif

                        </div>


                        {{-- ACTION --}}
                        <div class="row-actions">

                            <a href="{{ route(Auth::user()->role === 'bidan' ? 'bidan.balita.kms' : 'kader.balita.kms', $item) }}"
                                class="btn-kms">
                                <i class="fa-solid fa-chart-line"></i>
                                Lihat KMS
                            </a>

                            @if (Auth::user()->role === 'kader')
                                <a href="{{ route('kader.balita.edit', $item->id) }}" class="btn-edit"
                                    title="Edit">
                                    <i class="fa-solid fa-pen" style="font-size: 11px;"></i>
                                </a>
                            @endif

                        </div>

                    </div>

                </div>

            @empty

                <div class="empty-state">

                    <i class="fa-solid fa-child"></i>

                    <h3>
                        Belum ada data balita
                    </h3>

                    <p>
                        Data balita yang terdaftar akan ditampilkan di sini.
                    </p>

                </div>

            @endforelse

        </div>

        {{-- PAGINATION --}}
        @if ($balita->hasPages())
            <div class="pagination-wrap">
                {{-- Prev --}}
                @if ($balita->onFirstPage())
                    <span class="page-btn page-btn-disabled">
                        <i class="fa-solid fa-chevron-left"></i>
                    </span>
                @else
                    <a href="{{ $balita->previousPageUrl() }}" class="page-btn ajax-page-link">
                        <i class="fa-solid fa-chevron-left"></i>
                    </a>
                @endif

                {{-- Page numbers (compact window with ellipsis) --}}
                @php
                    $currentPage = $balita->currentPage();
                    $lastPage = $balita->lastPage();
                    $startPage = max(1, $currentPage - 1);
                    $endPage = min($lastPage, $currentPage + 1);
                @endphp

                @if ($startPage > 1)
                    <a href="{{ $balita->url(1) }}" class="page-btn ajax-page-link">1</a>
                    @if ($startPage > 2)
                        <span class="page-btn page-btn-disabled" aria-hidden="true">&hellip;</span>
                    @endif
                @endif

                @foreach ($balita->getUrlRange($startPage, $endPage) as $page => $url)
                    @if ($page == $currentPage)
                        <span class="page-btn page-btn-active" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="page-btn ajax-page-link">{{ $page }}</a>
                    @endif
                @endforeach

                @if ($endPage < $lastPage)
                    @if ($endPage < $lastPage - 1)
                        <span class="page-btn page-btn-disabled" aria-hidden="true">&hellip;</span>
                    @endif
                    <a href="{{ $balita->url($lastPage) }}" class="page-btn ajax-page-link">{{ $lastPage }}</a>
                @endif

                {{-- Next --}}
                @if ($balita->hasMorePages())
                    <a href="{{ $balita->nextPageUrl() }}" class="page-btn ajax-page-link">
                        <i class="fa-solid fa-chevron-right"></i>
                    </a>
                @else
                    <span class="page-btn page-btn-disabled">
                        <i class="fa-solid fa-chevron-right"></i>
                    </span>
                @endif
            </div>
        @endif

    </div>
</div>
