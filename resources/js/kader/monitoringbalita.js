// Prevanta — Monitoring Balita Smooth AJAX Filter & Pagination
// Menggunakan event delegation agar tidak perlu re-bind dan tidak bocor saat DOM berganti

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

                // Smooth scroll di mobile jika sudah scroll ke bawah
                const panel = document.querySelector('.monitoring-panel');
                if (panel && window.innerWidth < 768) {
                    const rect = panel.getBoundingClientRect();
                    if (rect.top < 0) {
                        panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                }
            })
            .catch(err => {
                console.error('AJAX gagal, fallback reload:', err);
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
