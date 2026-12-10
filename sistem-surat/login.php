<?php
require_once __DIR__ . '/config/auth.php';

// Jika sudah login, arahkan langsung ke dashboard sesuai role
if (!empty($_SESSION['user'])) {
    $role = $_SESSION['user']['role'] ?? '';
    $redirectMap = [
        'siswa'   => 'siswa/dashboard.php',
        'tu'      => 'tu/dashboard.php',
        'pejabat' => 'pejabat/dashboard.php',
        'kepsek'  => 'pejabat/dashboard.php',
        'admin'   => 'admin/users.php',
    ];
    if (isset($redirectMap[$role])) {
        header('Location: ' . $redirectMap[$role]);
        exit;
    }
}

// Ambil pesan notifikasi / error login secara aman
$flash = null;
if (function_exists('get_flash')) {
    $flash = get_flash();
} elseif (!empty($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
} elseif (!empty($_SESSION['error'])) {
    $flash = ['type' => 'danger', 'message' => $_SESSION['error']];
    unset($_SESSION['error']);
} elseif (!empty($_GET['error'])) {
    $flash = ['type' => 'danger', 'message' => 'Username atau kata sandi tidak sesuai.'];
}

$tokenCsrf = function_exists('csrf_token')
    ? csrf_token()
    : ($_SESSION['csrf_token'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — E-Surat Siswa SMK PGRI 2 Ponorogo</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=3">
</head>
<body class="login-split-body">

<div class="login-split-wrapper">
    <!-- SISI KIRI: FORMULIR LOGIN -->
    <section class="login-left-pane">
        <div class="login-left-inner">
            <!-- Header Identitas Sekolah -->
            <div class="login-brand-header">
                <div class="login-logo-box">
                    <img src="assets/img/logo-smk.jpg"
                         alt="Logo SMK PGRI 2 Ponorogo"
                         onerror="if(!this.dataset.triedPng){this.dataset.triedPng='1';this.src='assets/img/logo-smk.png';}else{this.style.display='none';this.nextElementSibling.style.display='flex';}">
                    <div class="login-logo-fallback" style="display:none;">SMK</div>
                </div>
                <div class="login-brand-text">
                    <h1>E-Surat Siswa</h1>
                    <p class="school-name">SMK PGRI 2 PONOROGO</p>
                    <span class="brand-pill">Sistem Pengajuan Surat Resmi</span>
                </div>
            </div>

            <!-- Sapaan -->
            <div class="login-heading">
                <h2>Selamat Datang Kembali</h2>
                <p>Masuk ke portal layanan persuratan siswa SMK PGRI 2 Ponorogo</p>
            </div>

            <!-- Alert / Pesan Error -->
            <?php if (!empty($flash) && !empty($flash['message'])): ?>
                <?php $alertType = ($flash['type'] ?? 'danger') === 'success' ? 'alert-success' : 'alert-danger'; ?>
                <div class="alert <?= $alertType ?>" style="margin-bottom: 1.15rem;">
                    <?= htmlspecialchars($flash['message']) ?>
                </div>
            <?php endif; ?>

            <!-- Kartu Form Login -->
            <div class="login-form-card">
                <form action="proses/login.php" method="POST" id="form-login" autocomplete="on">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($tokenCsrf) ?>">

                    <!-- NIS / Username -->
                    <div class="login-field">
                        <label for="login-username">NIS / Username</label>
                        <div class="login-input-group">
                            <span class="input-prefix-icon" aria-hidden="true">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="4" width="18" height="16" rx="2"/>
                                    <circle cx="9" cy="10" r="2"/>
                                    <path d="M15 8h2M15 12h2M7 16h10"/>
                                </svg>
                            </span>
                            <input type="text"
                                   id="login-username"
                                   name="username"
                                   class="form-control login-input"
                                   placeholder="Masukkan NIS atau username (Contoh: 241017)"
                                   required
                                   autofocus>
                        </div>
                    </div>

                    <!-- Kata Sandi -->
                    <div class="login-field">
                        <div class="login-label-row">
                            <label for="login-password">Kata Sandi</label>
                            <button type="button" class="link-forgot" id="btn-lupa-sandi">Lupa Kata Sandi?</button>
                        </div>
                        <div class="login-input-group">
                            <span class="input-prefix-icon" aria-hidden="true">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="4" y="11" width="16" height="10" rx="2"/>
                                    <path d="M8 11V7a4 4 0 0 1 8 0v4"/>
                                </svg>
                            </span>
                            <input type="password"
                                   id="login-password"
                                   name="password"
                                   class="form-control login-input has-suffix"
                                   placeholder="Masukkan kata sandi"
                                   required>
                            <button type="button"
                                    class="input-suffix-btn"
                                    id="toggle-password"
                                    title="Tampilkan / Sembunyikan Kata Sandi"
                                    aria-label="Tampilkan atau sembunyikan kata sandi">
                                <svg id="eye-icon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>
                        </div>
                        <small id="capslock-warning" class="capslock-hint" style="display:none;">
                            Peringatan: Tombol <strong>Caps Lock</strong> sedang aktif.
                        </small>
                    </div>

                    <!-- Opsi Ingat Saya -->
                    <div class="login-options-row">
                        <label class="remember-check">
                            <input type="checkbox" name="remember" value="1" checked>
                            <span>Ingat saya</span>
                        </label>
                    </div>

                    <!-- Tombol Submit -->
                    <button type="submit" class="btn btn-primary login-submit-btn">
                        <span>Masuk ke Sistem</span>
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path d="M5 12h14M13 6l6 6-6 6"/>
                        </svg>
                    </button>
                </form>
            </div>

            <!-- Info Lupa Sandi -->
            <div id="box-lupa-sandi" class="forgot-info-box" style="display:none;">
                Silakan hubungi <strong>Staf Tata Usaha (TU)</strong> di Ruang Pelayanan Administrasi dengan menunjukkan kartu pelajar untuk reset kata sandi akun Anda.
            </div>

            <!-- Quick-Fill Akun Pengujian -->
            <div class="login-footer-area">
                <div class="demo-accounts-row">
                    <span class="demo-label">Akun Demo / Pengujian:</span>
                    <div class="demo-pills">
                        <button type="button" class="demo-pill" data-user="241017" data-pass="password">Siswa</button>
                        <button type="button" class="demo-pill" data-user="tu_sterida" data-pass="password">Staf TU</button>
                        <button type="button" class="demo-pill" data-user="kepsek" data-pass="password">Kepala Sekolah</button>
                        <button type="button" class="demo-pill" data-user="admin" data-pass="password">Admin</button>
                    </div>
                </div>
                <p class="login-help-note">
                    Butuh bantuan login? Hubungi petugas Tata Usaha di Ruang Pelayanan
                </p>
            </div>
        </div>
    </section>

    <!-- SISI KANAN: PANEL VISUAL ALUR PENGAJUAN SURAT -->
    <aside class="login-right-pane">
        <div class="login-right-bg-pattern" aria-hidden="true"></div>

        <div class="login-right-content">
            <div class="showcase-header">
                <h2>Alur Pengajuan Surat Siswa</h2>
                <p>Layanan persuratan mandiri, terverifikasi, dan terbit secara digital</p>
            </div>

            <div class="showcase-stage">
                <div class="glass-steps-list">
                    <div class="glass-step-card">
                        <div class="glass-step-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                <polyline points="14 2 14 8 20 8"/>
                                <line x1="12" y1="18" x2="12" y2="12"/>
                                <line x1="9" y1="15" x2="15" y2="15"/>
                            </svg>
                        </div>
                        <div class="glass-step-body">
                            <h3>01. Ajukan Surat Mandiri</h3>
                            <p>Siswa memilih jenis surat, mengisi keperluan, dan mengunggah berkas syarat</p>
                        </div>
                    </div>

                    <div class="glass-step-connector" aria-hidden="true"></div>

                    <div class="glass-step-card">
                        <div class="glass-step-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M9 11l3 3L22 4"/>
                                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                            </svg>
                        </div>
                        <div class="glass-step-body">
                            <h3>02. Verifikasi Staf Tata Usaha</h3>
                            <p>Petugas memeriksa dokumen dan kelengkapan secara real-time</p>
                        </div>
                    </div>

                    <div class="glass-step-connector" aria-hidden="true"></div>

                    <div class="glass-step-card">
                        <div class="glass-step-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                                <path d="M9 12l2 2 4-4"/>
                            </svg>
                        </div>
                        <div class="glass-step-body">
                            <h3>03. Persetujuan Kepala Sekolah</h3>
                            <p>Persetujuan berjenjang dan penerbitan nomor surat otomatis</p>
                        </div>
                    </div>

                    <div class="glass-step-connector" aria-hidden="true"></div>

                    <div class="glass-step-card">
                        <div class="glass-step-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                <polyline points="7 10 12 15 17 10"/>
                                <line x1="12" y1="15" x2="12" y2="3"/>
                            </svg>
                        </div>
                        <div class="glass-step-body">
                            <h3>04. Unduh &amp; Cetak PDF</h3>
                            <p>Surat resmi bertanda tangan digital siap diunduh dan dicetak</p>
                        </div>
                    </div>
                </div>

                <!-- Miniatur Dokumen Surat Terbit -->
                <div class="floating-doc-preview" aria-hidden="true">
                    <div class="doc-mini-card">
                        <div class="doc-mini-head">
                            <img src="assets/img/logo-smk.jpg" alt="" onerror="if(!this.dataset.triedPng){this.dataset.triedPng='1';this.src='assets/img/logo-smk.png';}else{this.style.display='none';}">
                            <div>
                                <strong>SMK PGRI 2 PONOROGO</strong>
                                <span>SURAT KETERANGAN RESMI</span>
                            </div>
                        </div>
                        <div class="doc-mini-lines">
                            <span style="width:88%;"></span>
                            <span style="width:95%;"></span>
                            <span style="width:74%;"></span>
                            <span style="width:90%;"></span>
                        </div>
                        <div class="doc-mini-foot">
                            <div class="doc-seal"></div>
                            <div class="doc-sign">
                                <div class="sign-stroke"></div>
                                <span>Kepala Sekolah</span>
                            </div>
                        </div>
                    </div>
                    <div class="doc-valid-badge">
                        <span class="valid-dot">✓</span>
                        <span>Surat Terbit &amp; Valid</span>
                    </div>
                </div>
            </div>

            <div class="showcase-footer-pill">
                SMK PGRI 2 PONOROGO — Terakreditasi A — Ponorogo, Jawa Timur
            </div>
        </div>
    </aside>
</div>

<script src="assets/js/app.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const userInput = document.getElementById('login-username');
    const passInput = document.getElementById('login-password');
    const toggleBtn = document.getElementById('toggle-password');
    const capsWarn  = document.getElementById('capslock-warning');
    const lupaBtn   = document.getElementById('btn-lupa-sandi');
    const lupaBox   = document.getElementById('box-lupa-sandi');

    if (toggleBtn && passInput) {
        toggleBtn.addEventListener('click', () => {
            const isHidden = passInput.type === 'password';
            passInput.type = isHidden ? 'text' : 'password';
            toggleBtn.style.color = isHidden ? '#2563eb' : '';
        });
    }

    if (passInput && capsWarn) {
        const checkCaps = (e) => {
            if (typeof e.getModifierState === 'function') {
                capsWarn.style.display = e.getModifierState('CapsLock') ? 'block' : 'none';
            }
        };
        passInput.addEventListener('keyup', checkCaps);
        passInput.addEventListener('keydown', checkCaps);
    }

    if (lupaBtn && lupaBox) {
        lupaBtn.addEventListener('click', () => {
            const isVisible = lupaBox.style.display === 'block';
            lupaBox.style.display = isVisible ? 'none' : 'block';
        });
    }

    document.querySelectorAll('.demo-pill').forEach((btn) => {
        btn.addEventListener('click', () => {
            userInput.value = btn.dataset.user || '';
            passInput.value = btn.dataset.pass || '';
            userInput.focus();

            document.querySelectorAll('.demo-pill').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
        });
    });
});
</script>
</body>
</html>