<article class="health-history-card" aria-labelledby="health-history-title">
    <header class="health-history-head">
        <div class="health-history-heading">
            <span class="health-history-icon" aria-hidden="true">
                <i class="fa-solid fa-syringe"></i>
                <i class="fa-solid fa-prescription-bottle-medical"></i>
            </span>

            <div>
                <div class="health-history-title-line">
                    <h2 id="health-history-title">Riwayat Imunisasi &amp; Suplementasi Vitamin</h2>
                    <span>{{ method_exists($healthHistory, 'total') ? $healthHistory->total() : $healthHistory->count() }} Riwayat Tercatat</span>
                </div>
                <p>Catatan berkala imunisasi dan pemberian vitamin balita.</p>
            </div>
        </div>

        <span class="health-kia-badge">
            <i class="fa-solid fa-shield-heart"></i>
            Buku KIA Digital Posyandu
        </span>
    </header>

    @if ($healthHistory->isNotEmpty())
        {{-- MOBILE COMPACT SERVICE CARDS (<= 1024px, Selaras _CompactServiceCard prevanta_mobile) --}}
        <div class="pm-service-list web-mobile-only">
            @foreach ($healthHistory as $record)
                <div class="pm-service-card">
                    <span class="health-record-icon health-record-icon-{{ $record['tone'] }}" aria-hidden="true">
                        <i class="fa-solid {{ $record['icon'] }}"></i>
                    </span>
                    <div class="pm-service-body">
                        <div class="pm-service-top">
                            <strong class="pm-service-name">{{ $record['name'] }}</strong>
                            <span class="pm-service-status">
                                <i class="fa-solid fa-check" aria-hidden="true"></i>
                                {{ $record['status'] }}
                            </span>
                        </div>
                        @if ($record['description'])
                            <p class="pm-service-desc">{{ $record['description'] }}</p>
                        @endif
                        <div class="pm-service-meta">
                            <span><i class="fa-regular fa-calendar" aria-hidden="true"></i> {{ $record['date'] }} &bull; {{ $record['age'] }}</span>
                            <span><i class="fa-regular fa-user" aria-hidden="true"></i> {{ $record['recorder'] }}</span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- DESKTOP TABLE (>= 1025px, 100% Tetap Asli) --}}
        <div class="health-table-scroll web-desktop-only" tabindex="0" role="region" aria-label="Tabel Riwayat Imunisasi dan Suplementasi Vitamin">
            <table class="health-history-table">
                <thead>
                    <tr>
                        <th scope="col">Jenis Imunisasi / Vitamin</th>
                        <th scope="col">Tanggal Pemberian</th>
                        <th scope="col">Status</th>
                        <th scope="col">Kader / Petugas PJ</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($healthHistory as $record)
                        <tr>
                            <td>
                                <div class="health-record-kind">
                                    <span class="health-record-icon health-record-icon-{{ $record['tone'] }}" aria-hidden="true">
                                        <i class="fa-solid {{ $record['icon'] }}"></i>
                                    </span>
                                    <div class="health-record-main">
                                        <strong>{{ $record['name'] }}</strong>
                                        <small>{{ $record['description'] ?: $record['type'] }}</small>
                                    </div>
                                </div>
                            </td>
                            <td class="health-record-date">
                                <strong>{{ $record['date'] }}</strong>
                                <small>{{ $record['age'] }}</small>
                            </td>
                            <td>
                                <span class="health-record-status">
                                    <i class="fa-solid fa-check"></i>
                                    {{ $record['status'] }}
                                </span>
                            </td>
                            <td class="health-record-officer">
                                <strong>{{ $record['recorder'] }}</strong>
                                <small>{{ $record['recorderRole'] }}</small>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <footer class="health-history-footer">
            <span>
                <i class="fa-regular fa-circle-info"></i>
                Seluruh data disinkronisasikan dengan Kartu Menuju Sehat (KMS) Posyandu.
            </span>
            <strong>Diperbarui: {{ $healthLastUpdated }}</strong>
        </footer>

        @if (method_exists($healthHistory, 'total') && $healthHistory->total() > 0)
            @php
                $hCur = $healthHistory->currentPage();
                $hLast = $healthHistory->lastPage();
                $hTokens = $hLast <= 1 ? [1] : ($hLast <= 5
                    ? range(1, $hLast)
                    : ($hCur <= 3
                        ? [1, 2, 3, 4, null, $hLast]
                        : ($hCur >= $hLast - 2
                            ? [1, null, $hLast - 3, $hLast - 2, $hLast - 1, $hLast]
                            : [1, null, $hCur - 1, $hCur, $hCur + 1, null, $hLast])));
            @endphp
            <div class="pm-pagination-wrap pm-pagination-wrap--inside">
                <p class="pm-pagination-summary">
                    Menampilkan {{ $healthHistory->firstItem() ?? 0 }}&ndash;{{ $healthHistory->lastItem() ?? 0 }} dari {{ $healthHistory->total() }} riwayat layanan &bull; Hal {{ $hCur }}/{{ $hLast }}
                </p>

                @if ($hLast > 1)
                    <nav class="pm-pagination-bar" aria-label="Navigasi halaman riwayat imunisasi dan vitamin">
                        <a
                            href="{{ $healthHistory->previousPageUrl() ?: '#' }}"
                            class="pm-page-btn is-nav {{ $healthHistory->onFirstPage() ? 'is-disabled' : '' }}"
                            aria-label="Halaman sebelumnya"
                        >
                            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                        </a>

                        @foreach ($hTokens as $tok)
                            @if ($tok === null)
                                <span class="pm-page-ellipsis" aria-hidden="true">&hellip;</span>
                            @elseif ($tok === $hCur)
                                <span class="pm-page-btn is-active" aria-current="page">{{ $tok }}</span>
                            @else
                                <a href="{{ $healthHistory->url($tok) }}" class="pm-page-btn">{{ $tok }}</a>
                            @endif
                        @endforeach

                        <a
                            href="{{ $healthHistory->nextPageUrl() ?: '#' }}"
                            class="pm-page-btn is-nav {{ $hCur >= $hLast ? 'is-disabled' : '' }}"
                            aria-label="Halaman berikutnya"
                        >
                            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                        </a>
                    </nav>
                @endif
            </div>
        @endif
    @else
        <div class="measurement-empty health-empty">
            <span><i class="fa-solid fa-shield-heart"></i></span>
            <h2>Belum ada riwayat imunisasi atau vitamin</h2>
            <p>Catatan pemberian imunisasi dan vitamin anak akan tampil di bagian ini.</p>
        </div>
    @endif
</article>
