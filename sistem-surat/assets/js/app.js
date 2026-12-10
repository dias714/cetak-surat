document.addEventListener('DOMContentLoaded', () => {
    // 1. Pencarian Cepat Tabel (Real-Time Search)
    const searchInput = document.getElementById('live-table-search');
    const table = document.getElementById('searchable-table');

    if (searchInput && table) {
        const rows = Array.from(table.querySelectorAll('tbody tr[data-search]'));
        searchInput.addEventListener('input', () => {
            const keyword = searchInput.value.trim().toLowerCase();
            rows.forEach((row) => {
                const haystack = row.getAttribute('data-search') || '';
                const isMatch = haystack.includes(keyword);
                row.style.display = isMatch ? '' : 'none';
            });
        });
    }

    // 2. Info Persyaratan Otomatis saat Siswa Memilih Jenis Surat
    const jenisSelect = document.getElementById('jenis_surat_id');
    const infoSyarat = document.getElementById('info-syarat');

    if (jenisSelect && infoSyarat) {
        const updateSyarat = () => {
            const opt = jenisSelect.options[jenisSelect.selectedIndex];
            const syarat = opt ? opt.getAttribute('data-syarat') : '';
            if (syarat && syarat.trim() !== '') {
                infoSyarat.innerHTML = '<strong>Persyaratan Berkas:</strong> ' + syarat;
                infoSyarat.style.display = 'block';
            } else {
                infoSyarat.style.display = 'none';
            }
        };
        jenisSelect.addEventListener('change', updateSyarat);
        updateSyarat();
    }

    // 3. Animasi Angka Naik (Counter Roll-Up) pada Kartu KPI
    const statValues = document.querySelectorAll('.stat-value');
    statValues.forEach((el) => {
        const rawText = el.textContent.trim();
        const target = parseInt(rawText, 10);
        if (!isNaN(target) && target > 0 && String(target) === rawText) {
            const duration = 550;
            const startTime = performance.now();

            const step = (now) => {
                const progress = Math.min((now - startTime) / duration, 1);
                const eased = 1 - Math.pow(1 - progress, 3); // easeOutCubic
                el.textContent = Math.round(eased * target);
                if (progress < 1) {
                    requestAnimationFrame(step);
                } else {
                    el.textContent = target;
                }
            };
            requestAnimationFrame(step);
        }
    });

    // 4. Umpan Balik Loading pada Form POST (Cegah Klik Ganda)
    const forms = document.querySelectorAll('form[method="POST"], form[method="post"]');
    forms.forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (e.defaultPrevented) return;
            const submitter = e.submitter || form.querySelector('button[type="submit"]');
            if (submitter && !submitter.classList.contains('btn-loading')) {
                const label = submitter.textContent.trim();
                submitter.classList.add('btn-loading');
                submitter.innerHTML = `<span class="btn-spinner"></span><span>${label || 'Memproses...'}</span>`;
            }
        });
    });

    // 5. Animasi Perpindahan Halaman & Top Progress Bar
    const progressBar = document.createElement('div');
    progressBar.className = 'page-progress-bar';
    document.body.appendChild(progressBar);

    const startProgress = () => {
        progressBar.classList.add('active');
        progressBar.style.width = '35%';
        requestAnimationFrame(() => {
            progressBar.style.width = '78%';
        });
    };

    const finishProgress = () => {
        progressBar.style.width = '100%';
        setTimeout(() => {
            progressBar.classList.remove('active');
            progressBar.style.width = '0%';
        }, 220);
    };

    // Jalankan animasi selesai saat halaman baru dimuat
    startProgress();
    setTimeout(finishProgress, 180);

    // Tangani klik tautan internal untuk animasi keluar yang halus
    document.addEventListener('click', (e) => {
        const link = e.target.closest('a[href]');
        if (!link) return;

        // Abaikan jika klik tengah, Ctrl/Cmd+klik, tab baru, download, atau link eksternal
        if (
            e.defaultPrevented ||
            e.button !== 0 ||
            e.metaKey ||
            e.ctrlKey ||
            e.shiftKey ||
            e.altKey ||
            link.target === '_blank' ||
            link.hasAttribute('download') ||
            link.hasAttribute('onclick')
        ) {
            return;
        }

        const rawHref = link.getAttribute('href') || '';
        if (
            rawHref === '' ||
            rawHref.startsWith('#') ||
            rawHref.startsWith('javascript:') ||
            rawHref.startsWith('mailto:') ||
            rawHref.startsWith('tel:')
        ) {
            return;
        }

        const targetUrl = new URL(link.href, window.location.origin);
        if (targetUrl.origin !== window.location.origin) return;

        // Abaikan jika hanya berpindah anchor di halaman yang sama
        if (
            targetUrl.pathname === window.location.pathname &&
            targetUrl.search === window.location.search &&
            targetUrl.hash !== ''
        ) {
            return;
        }

        e.preventDefault();
        startProgress();
        document.body.classList.add('page-leaving');

        setTimeout(() => {
            window.location.href = link.href;
        }, 160);
    });

    // Pulihkan tampilan jika pengguna menekan tombol Back/Forward browser (bfcache)
    window.addEventListener('pageshow', (event) => {
        document.body.classList.remove('page-leaving');
        if (event.persisted) {
            finishProgress();
        }
    });

    // 6. Transisi Memudar Otomatis pada Notifikasi (.alert) setelah 4,5 Detik
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach((alertBox) => {
        setTimeout(() => {
            alertBox.classList.add('alert-hiding');
            setTimeout(() => alertBox.remove(), 350);
        }, 4500);
    });
});