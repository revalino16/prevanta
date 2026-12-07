<div
    class="growth-chart-panel"
    data-chart-panel="{{ $chartKey }}"
    @if ($chartKey !== 'tb-u') hidden @endif
>
    @if (!empty($chart['chartTitle']))
        {{-- Header Khas Buku KIA / WHO --}}
        <div class="who-chart-header who-theme-{{ strtolower($chart['gender'] ?? 'l') }}">
            <div class="who-header-left">
                <span class="who-header-badge">{{ $chart['standardTag'] ?? 'WHO Child Growth Standards' }}</span>
                <h3 class="who-header-title">{{ $chart['chartTitle'] }}</h3>
            </div>
            <div class="who-header-right">
                <span class="who-gender-pill who-gender-{{ strtolower($chart['gender'] ?? 'l') }}">
                    <i class="fa-solid {{ ($chart['gender'] ?? 'L') === 'P' ? 'fa-venus' : 'fa-mars' }}"></i>
                    {{ $chart['genderLabel'] }}
                </span>
            </div>
        </div>
    @else
        <div style="display: flex; justify-content: space-between; align-items: baseline; flex-wrap: wrap; gap: 8px;">
            <p class="chart-description">{{ $chart['description'] }}</p>
        </div>
    @endif

    <div class="kms-scroll-hint" aria-hidden="true">
        <i class="fa-solid fa-arrows-left-right"></i>
        <span>Geser grafik ke samping untuk melihat rentang penuh &bull; Ketuk titik untuk detail</span>
    </div>

    <div class="who-chart-stage">
        <div
            class="chart-shell who-chart-wrapper"
            tabindex="0"
            role="region"
            aria-label="Grafik pertumbuhan {{ $chart['label'] }} {{ $balita->nama }}"
        >
            <svg
                class="growth-chart who-growth-svg who-density-{{ $chart['pointDensity'] ?? 'medium' }}"
                viewBox="0 0 960 410"
                role="img"
                aria-labelledby="growth-chart-title-{{ $chartKey }} growth-chart-description-{{ $chartKey }}"
            >
            <title id="growth-chart-title-{{ $chartKey }}">
                Grafik {{ $chart['label'] }} {{ $balita->nama }}
            </title>
            <desc id="growth-chart-description-{{ $chartKey }}">{{ $chart['description'] }}</desc>

            <defs>
                {{-- Pattern / shadow bila diperlukan --}}
            </defs>

            {{-- Background Bidang Grafik --}}
            <rect
                x="68"
                y="28"
                width="792"
                height="290"
                class="who-chart-canvas-bg"
            ></rect>

            {{-- 1. Zona Warna Melengkung Standar WHO (Polygon Shading) --}}
            @if (!empty($chart['curvedZones']))
                @foreach ($chart['curvedZones'] as $zone)
                    <polygon points="{{ $zone['points'] }}" class="chart-zone chart-zone-{{ $zone['type'] }}"></polygon>
                @endforeach
            @elseif (!empty($chart['showsZones']) && $chart['showsZones'])
                <rect x="68" y="69.43" width="792" height="165.71" class="chart-zone chart-zone-normal"></rect>
                <rect x="68" y="235.14" width="792" height="41.43" class="chart-zone chart-zone-warning"></rect>
                <rect x="68" y="276.57" width="792" height="41.43" class="chart-zone chart-zone-danger"></rect>
            @endif

            {{-- 2. Grid Milimeter Blok Rapat: Vertikal (Sumbu X) --}}
            @if (!empty($chart['xMinorGrid']))
                @foreach ($chart['xMinorGrid'] as $xGrid)
                    <line
                        x1="{{ $xGrid['x'] }}"
                        y1="28"
                        x2="{{ $xGrid['x'] }}"
                        y2="318"
                        class="{{ $xGrid['isYear'] ? 'who-grid-year' : ($xGrid['isStep'] ? 'who-grid-step' : 'who-grid-minor') }}"
                    ></line>
                @endforeach
            @else
                @foreach ($chart['xTicks'] as $tick)
                    <line
                        x1="{{ $tick['x'] }}"
                        y1="28"
                        x2="{{ $tick['x'] }}"
                        y2="318"
                        class="chart-grid-line"
                    ></line>
                @endforeach
            @endif

            {{-- 3. Grid Milimeter Blok Rapat: Horizontal (Sumbu Y) --}}
            @if (!empty($chart['yMinorGrid']))
                @foreach ($chart['yMinorGrid'] as $yGrid)
                    <line
                        x1="68"
                        y1="{{ $yGrid['y'] }}"
                        x2="860"
                        y2="{{ $yGrid['y'] }}"
                        class="{{ $yGrid['val'] % 10 === 0 ? 'who-grid-ten' : ($yGrid['isMajor'] ? 'who-grid-five' : 'who-grid-minor') }}"
                    ></line>
                @endforeach
            @else
                @foreach ($chart['yTicks'] as $tick)
                    <line
                        x1="68"
                        y1="{{ $tick['y'] }}"
                        x2="860"
                        y2="{{ $tick['y'] }}"
                        class="chart-grid-line"
                    ></line>
                @endforeach
            @endif

            {{-- 4. Label Angka Sumbu Y di SISI KIRI SAJA (Sisi kanan khusus badge Z-Score agar tidak bertumpuk) --}}
            @foreach ($chart['yTicks'] as $tick)
                <text x="60" y="{{ $tick['y'] + 3.5 }}" class="who-axis-num who-num-left">
                    {{ $tick['label'] }}
                </text>
            @endforeach

            {{-- 5. Label Angka Sumbu X (Umur Balita Bulan/Tahun) --}}
            @foreach ($chart['xTicks'] as $tick)
                <text x="{{ $tick['x'] }}" y="334" class="who-x-label">
                    {{ $tick['label'] }}
                </text>
            @endforeach

            {{-- 6. Kurva Baku WHO (3, 2, 0, -2, -3 SD) dengan Label di Luar Sisi Kanan Frame --}}
            @if (!empty($chart['whoCurves']))
                @foreach ($chart['whoCurves'] as $curve)
                    <polyline
                        points="{{ $curve['points'] }}"
                        class="who-curve who-curve-{{ $curve['tone'] }}"
                    ></polyline>
                    {{-- Teks Angka Z-score Sepenuhnya di Luar Grafik (x = 868, sejajar dengan angka sumbu) --}}
                    <text
                        x="868"
                        y="{{ $curve['end']['y'] + 3.5 }}"
                        class="who-badge-text who-badge-text-{{ $curve['tone'] }}"
                    >{{ $curve['short'] }}</text>
                @endforeach
            @endif

            {{-- 7. Garis Hubung & Titik Plotting Aktual Balita --}}
            @if (count($chart['points']) > 1)
                <polyline points="{{ $chart['polyline'] }}" class="who-child-line"></polyline>
            @endif

            @php
                $pointRadius = $chart['pointRadius'] ?? 2.2;
                $latestPointRadius = $chart['latestPointRadius'] ?? 3.5;
                $hitRadius = $chart['hitRadius'] ?? 6.0;
            @endphp

            @foreach ($chart['points'] as $point)
                @php
                    $isLatest = !empty($point['isLatest']);
                    $dotRadius = $isLatest ? $latestPointRadius : $pointRadius;
                @endphp
                <g
                    class="who-child-point-group {{ $isLatest ? 'is-latest' : '' }}"
                    tabindex="0"
                    role="graphics-symbol"
                    aria-label="{{ $point['tooltip'] }}"
                    data-tooltip="{{ $point['tooltip'] }}"
                    data-latest="{{ $isLatest ? 'true' : 'false' }}"
                >
                    <title>{{ $point['tooltip'] }}</title>
                    <circle
                        cx="{{ $point['x'] }}"
                        cy="{{ $point['y'] }}"
                        r="{{ $hitRadius }}"
                        class="who-child-hit"
                    ></circle>
                    @if ($isLatest)
                        <circle
                            cx="{{ $point['x'] }}"
                            cy="{{ $point['y'] }}"
                            r="{{ $dotRadius + 2.2 }}"
                            class="who-child-latest-halo"
                        ></circle>
                    @endif
                    <circle
                        cx="{{ $point['x'] }}"
                        cy="{{ $point['y'] }}"
                        r="{{ $dotRadius }}"
                        class="who-child-point {{ $isLatest ? 'who-child-point-latest' : '' }}"
                    ></circle>
                </g>
            @endforeach

            {{-- 8. Frame Border Grafik --}}
            <rect
                x="68"
                y="28"
                width="792"
                height="290"
                class="who-chart-frame"
            ></rect>

            {{-- 9. Keterangan Judul Sumbu Bahasa Indonesia --}}
            @if (!empty($chart['xAxisTitle']))
                <text x="464" y="365" class="who-title-axis-x">{{ $chart['xAxisTitle'] }}</text>
            @endif

            @if (!empty($chart['yAxisTitle']))
                {{-- Sumbu Y Kiri --}}
                <text
                    x="-173"
                    y="18"
                    transform="rotate(-90)"
                    class="who-title-axis-y"
                    text-anchor="middle"
                >{{ $chart['yAxisTitle'] }}</text>
            @endif

            {{-- Tampilan Kosong Bila Belum Ada Data --}}
            @if (empty($chart['points']))
                <rect x="280" y="140" width="368" height="65" rx="8" fill="rgba(255,255,255,0.9)" stroke="#e2d9cf"></rect>
                <text x="464" y="166" class="chart-empty-title">{{ $chart['emptyTitle'] }}</text>
                <text x="464" y="188" class="chart-empty-copy">{{ $chart['emptyCopy'] }}</text>
            @endif
        </svg>
        </div>
        <div
            class="who-chart-tooltip"
            id="who-chart-tooltip-{{ $chartKey }}"
            role="tooltip"
            hidden
        ></div>
    </div>

    @if (!empty($chart['points']))
        <div class="pm-kms-touch-hint web-mobile-only" aria-hidden="true">
            <i class="fa-solid fa-hand-pointer"></i>
            <span>Ketuk titik pada grafik untuk melihat detail pengukuran</span>
        </div>
    @endif

    <div class="chart-legend who-chart-legend">
        @foreach ($chart['legends'] as $legend)
            <span>
                <i class="legend-dot legend-{{ $legend['tone'] }}"></i>
                {{ $legend['label'] }}
            </span>
        @endforeach
    </div>

    <p class="chart-note">* {{ $chart['note'] }}</p>
</div>

@pushOnce('scripts', 'growth-chart-tooltip')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const stages = document.querySelectorAll('.who-chart-stage');

    if (!stages.length) {
        return;
    }

    const activeControllers = [];

    stages.forEach(function (stage) {
        const tooltip = stage.querySelector('.who-chart-tooltip');
        const wrapper = stage.querySelector('.who-chart-wrapper');
        const pointGroups = stage.querySelectorAll('.who-child-point-group');

        if (!tooltip || !pointGroups.length) {
            return;
        }

        let activeGroup = null;
        let hideTimer = null;

        const clearHideTimer = function () {
            if (hideTimer !== null) {
                window.clearTimeout(hideTimer);
                hideTimer = null;
            }
        };

        const hideTooltip = function () {
            clearHideTimer();
            if (activeGroup) {
                activeGroup.classList.remove('is-active');
                activeGroup.removeAttribute('aria-describedby');
                activeGroup = null;
            }
            tooltip.hidden = true;
            tooltip.classList.remove('is-visible', 'is-below');
        };

        const scheduleHide = function () {
            clearHideTimer();
            hideTimer = window.setTimeout(hideTooltip, 110);
        };

        const showTooltip = function (group) {
            const text = group.dataset.tooltip;
            if (!text) {
                return;
            }

            clearHideTimer();

            if (activeGroup && activeGroup !== group) {
                activeGroup.classList.remove('is-active');
                activeGroup.removeAttribute('aria-describedby');
            }

            activeGroup = group;
            group.classList.add('is-active');
            group.setAttribute('aria-describedby', tooltip.id);

            tooltip.textContent = '';

            if (group.dataset.latest === 'true') {
                const badge = document.createElement('span');
                badge.className = 'who-chart-tooltip-badge';
                badge.textContent = 'Pengukuran Terbaru';
                tooltip.appendChild(badge);
            }

            const body = document.createElement('span');
            body.className = 'who-chart-tooltip-text';
            body.textContent = text;
            tooltip.appendChild(body);

            tooltip.hidden = false;
            tooltip.classList.remove('is-below');

            const dot = group.querySelector('.who-child-point') || group;
            const stageRect = stage.getBoundingClientRect();
            const dotRect = dot.getBoundingClientRect();
            const tipRect = tooltip.getBoundingClientRect();

            const dotCenterX = (dotRect.left + dotRect.right) / 2 - stageRect.left;
            const dotTopY = dotRect.top - stageRect.top;
            const dotBottomY = dotRect.bottom - stageRect.top;

            const margin = 8;
            const maxLeft = Math.max(margin, stageRect.width - tipRect.width - margin);
            const left = Math.min(maxLeft, Math.max(margin, dotCenterX - tipRect.width / 2));

            let top = dotTopY - tipRect.height - 10;
            if (top < margin) {
                top = dotBottomY + 10;
                tooltip.classList.add('is-below');
            }

            tooltip.style.left = left + 'px';
            tooltip.style.top = top + 'px';
            tooltip.classList.add('is-visible');
        };

        pointGroups.forEach(function (group) {
            const nativeTitle = group.querySelector('title');
            if (nativeTitle) {
                nativeTitle.remove();
            }

            group.addEventListener('mouseenter', function () {
                showTooltip(group);
            });

            group.addEventListener('mouseleave', function () {
                scheduleHide();
            });

            group.addEventListener('focus', function () {
                showTooltip(group);
            });

            group.addEventListener('blur', function () {
                hideTooltip();
            });

            group.addEventListener('click', function (event) {
                event.stopPropagation();
                if (!tooltip.hidden && tooltip.dataset.activeGroup === String(group.dataset.index || '')) {
                    hideTooltip();
                } else {
                    tooltip.dataset.activeGroup = String(group.dataset.index || '');
                    showTooltip(group);
                }
            });
        });

        document.addEventListener('click', function (event) {
            if (!stage.contains(event.target)) {
                hideTooltip();
            }
        });

        tooltip.addEventListener('mouseenter', clearHideTimer);
        tooltip.addEventListener('mouseleave', scheduleHide);

        if (wrapper) {
            wrapper.addEventListener('scroll', hideTooltip, { passive: true });
        }

        activeControllers.push(hideTooltip);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            activeControllers.forEach(function (hide) {
                hide();
            });
        }
    });

    document.querySelectorAll('[data-chart-target]').forEach(function (tabButton) {
        tabButton.addEventListener('click', function () {
            activeControllers.forEach(function (hide) {
                hide();
            });
        });
    });

    // Fullscreen KMS Chart Modal (Mobile & Tablet <= 1024px)
    const fsModal = document.getElementById('pmKmsFullscreenModal');
    const fsBody = document.getElementById('pmKmsFullscreenBody');
    const fsTitle = document.getElementById('pm-kms-fs-title');
    const openFsBtn = document.querySelector('[data-kms-fullscreen-open]');
    const closeFsBtn = document.querySelector('[data-kms-fullscreen-close]');

    if (fsModal && fsBody && openFsBtn) {
        const closeFs = function () {
            fsModal.classList.remove('is-open');
            fsModal.hidden = true;
            document.body.style.overflow = '';
            fsBody.innerHTML = '';
            openFsBtn.focus();
        };

        openFsBtn.addEventListener('click', function () {
            const activePanel = document.querySelector('.growth-chart-panel:not([hidden])');
            if (!activePanel) return;

            const panelTitle = activePanel.querySelector('.who-header-title')?.textContent?.trim();
            if (fsTitle) {
                fsTitle.textContent = panelTitle || 'Grafik Pertumbuhan (KMS)';
            }

            fsBody.innerHTML = '';

            const svgOriginal = activePanel.querySelector('.who-growth-svg');
            const legendOriginal = activePanel.querySelector('.who-chart-legend');

            if (svgOriginal) {
                const scrollWrap = document.createElement('div');
                scrollWrap.className = 'pm-kms-fs-canvas';
                const clonedSvg = svgOriginal.cloneNode(true);
                clonedSvg.classList.add('pm-kms-fs-svg');
                scrollWrap.appendChild(clonedSvg);
                fsBody.appendChild(scrollWrap);
            }

            if (legendOriginal) {
                const clonedLegend = legendOriginal.cloneNode(true);
                clonedLegend.classList.add('pm-kms-fs-legend');
                fsBody.appendChild(clonedLegend);
            }

            fsModal.hidden = false;
            fsModal.classList.add('is-open');
            document.body.style.overflow = 'hidden';
            closeFsBtn?.focus();
        });

        closeFsBtn?.addEventListener('click', closeFs);
        fsModal.addEventListener('click', function (event) {
            if (event.target === fsModal) {
                closeFs();
            }
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && fsModal.classList.contains('is-open')) {
                closeFs();
            }
        });
    }
});
</script>
@endPushOnce
