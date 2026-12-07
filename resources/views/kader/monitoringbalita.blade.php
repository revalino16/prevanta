@extends('kader.layouts.kader')

@section('title', 'Monitoring Balita — Prevanta')

@section('content')

    <main class="content">

        {{-- PAGE HEADER --}}
        <div class="page-head">

            <div>
                <div class="eyebrow">E-POSYANDU TERINTEGRASI</div>

                <h1>Monitoring Balita</h1>

                <p>
                    Kelola data antropometri, pantau kurva pertumbuhan balita, dan lakukan
                    tindakan intervensi gizi terpadu.
                </p>
            </div>

            <div class="page-head-actions">
                @if (Auth::user()->role === 'kader')
                    <a href="{{ route('kader.balita.tambah') }}" class="btn btn-primary">
                        <i class="fa-solid fa-user-plus"></i>
                        + Tambah Balita
                    </a>
                @endif
                <a href="{{ route(Auth::user()->role === 'bidan' ? 'bidan.monitoringbalita.pdf' : 'kader.monitoringbalita.pdf') }}"
                    class="btn btn-outline">
                    <i class="fa-solid fa-download"></i>
                    Unduh Rekap Laporan
                </a>
            </div>

        </div>


        {{-- SUCCESS MESSAGE --}}
        @if (session('success'))
            <div class="success-message">
                <i class="fa-solid fa-circle-check"></i>
                {{ session('success') }}
            </div>
        @endif


        {{-- WRAPPER UNTUK AJAX UPDATE --}}
        <div id="monitoring-ajax-wrapper">
            @include('kader.partials.monitoring-table')
        </div>

    </main>

@endsection


@push('styles')
    @vite('resources/css/kader/monitoringbalita.css')
@endpush


@push('scripts')
<script>
// Prevanta — Monitoring Balita Smooth AJAX Filter & Pagination
(function initMonitoringAjax() {
    function run() {
        const wrapper = document.getElementById('monitoring-ajax-wrapper');
        if (!wrapper) return;

        let debounceTimer = null;

        function showLoading() {
            const loading = document.getElementById('monitoring-loading');
            if (loading) {
                loading.style.display = 'flex';
            }
        }

        function hideLoading() {
            const loading = document.getElementById('monitoring-loading');
            if (loading) {
                loading.style.display = 'none';
            }
        }

        function loadMonitoringData(url, updateHistory = true) {
            showLoading();

            fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html'
                }
            })
            .then(response => {
                if (!response.ok) throw new Error('Network error: ' + response.status);
                return response.text();
            })
            .then(html => {
                wrapper.innerHTML = html;
                if (updateHistory) {
                    window.history.pushState({ path: url }, '', url);
                }

                // Smooth scroll di mobile jika posisi layar di bawah panel
                const panel = document.querySelector('.monitoring-panel');
                if (panel && window.innerWidth < 768) {
                    const rect = panel.getBoundingClientRect();
                    if (rect.top < 0) {
                        panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                }
            })
            .catch(err => {
                console.error('AJAX error, fallback reload:', err);
                window.location.href = url;
            })
            .finally(() => {
                hideLoading();
            });
        }

        // 1. Delegasi Klik: Tab Status, Reset Filter, & Pagination Links
        document.addEventListener('click', function (e) {
            // Cek Tab status
            const tab = e.target.closest('#monitoring-ajax-wrapper .tabs a.tab');
            if (tab) {
                e.preventDefault();
                const url = tab.getAttribute('href');
                if (url) loadMonitoringData(url);
                return;
            }

            // Cek Reset Filter
            const resetBtn = e.target.closest('#monitoring-ajax-wrapper #resetFilterLink');
            if (resetBtn) {
                e.preventDefault();
                const url = resetBtn.getAttribute('href');
                if (url) loadMonitoringData(url);
                return;
            }

            // Cek Toggle Accordion Card Balita di Mobile/Tablet (<= 1024px)
            if (window.matchMedia('(max-width: 1024px)').matches) {
                const whoHeader = e.target.closest('#monitoring-ajax-wrapper .balita-row .who');
                if (whoHeader && !e.target.closest('a, button:not(.pm-row-chevron)')) {
                    const row = whoHeader.closest('.balita-row');
                    if (row) {
                        const expanded = row.classList.toggle('is-expanded');
                        const chev = row.querySelector('.pm-row-chevron');
                        chev?.setAttribute('aria-expanded', expanded ? 'true' : 'false');
                    }
                    return;
                }
            }

            // Cek Pagination link
            const pageLink = e.target.closest('#monitoring-ajax-wrapper .pagination-wrap a.page-btn');
            if (pageLink) {
                e.preventDefault();
                const url = pageLink.getAttribute('href');
                if (url) loadMonitoringData(url);
                return;
            }
        });

        // 2. Delegasi Input: Search box (dengan debounce 300ms)
        document.addEventListener('input', function (e) {
            if (e.target && e.target.id === 'searchInput') {
                const form = document.getElementById('filterForm');
                if (!form) return;

                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => {
                    const formData = new FormData(form);
                    const params = new URLSearchParams(formData);
                    params.set('page', '1');
                    const url = `${form.getAttribute('action')}?${params.toString()}`;
                    loadMonitoringData(url);
                }, 300);
            }
        });

        // 3. Prevent Enter on Search Box dari reload halaman
        document.addEventListener('keydown', function (e) {
            if (e.target && e.target.id === 'searchInput' && e.key === 'Enter') {
                e.preventDefault();
                const form = document.getElementById('filterForm');
                if (!form) return;

                clearTimeout(debounceTimer);
                const formData = new FormData(form);
                const params = new URLSearchParams(formData);
                params.set('page', '1');
                const url = `${form.getAttribute('action')}?${params.toString()}`;
                loadMonitoringData(url);
            }
        });

        // 4. Delegasi Change: Gender dropdown
        document.addEventListener('change', function (e) {
            if (e.target && e.target.id === 'genderFilter') {
                const form = document.getElementById('filterForm');
                if (!form) return;

                const formData = new FormData(form);
                const params = new URLSearchParams(formData);
                params.set('page', '1');
                const url = `${form.getAttribute('action')}?${params.toString()}`;
                loadMonitoringData(url);
            }
        });

        // 5. Back / Forward button browser navigation
        window.addEventListener('popstate', function (e) {
            if (e.state && e.state.path) {
                loadMonitoringData(e.state.path, false);
            } else {
                loadMonitoringData(window.location.href, false);
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run);
    } else {
        run();
    }
})();
</script>
@endpush
