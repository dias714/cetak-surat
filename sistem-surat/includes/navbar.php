<?php
if (basename($_SERVER['SCRIPT_FILENAME']) === basename(__FILE__)) {
    http_response_code(403);
    exit('Akses langsung tidak diizinkan.');
}

$currentUri  = $_SERVER['REQUEST_URI'] ?? '';
$role        = $_SESSION['role'] ?? '';
$userNama    = $_SESSION['nama'] ?? 'Pengguna';
$logoFile    = __DIR__ . '/../assets/img/logo-sekolah.png';
$hasLogo     = is_file($logoFile);

$roleLabel = match ($role) {
    'siswa'   => 'Siswa',
    'tu'      => 'Staf Tata Usaha',
    'pejabat' => 'Kepala Sekolah',
    'admin'   => 'Administrator',
    default   => 'Pengguna',
};

$menus = match ($role) {
    'siswa' => [
        ['label' => 'Dashboard', 'url' => BASE_URL . '/siswa/dashboard.php', 'match' => '/siswa/dashboard.php'],
        ['label' => 'Ajukan Surat', 'url' => BASE_URL . '/siswa/pengajuan.php', 'match' => '/siswa/pengajuan.php'],
        ['label' => 'Riwayat Pengajuan', 'url' => BASE_URL . '/siswa/riwayat.php', 'match' => '/siswa/riwayat.php'],
    ],
    'tu' => [
        ['label' => 'Dashboard', 'url' => BASE_URL . '/tu/dashboard.php', 'match' => '/tu/dashboard.php'],
        ['label' => 'Verifikasi Surat', 'url' => BASE_URL . '/tu/daftar-pengajuan.php', 'match' => '/tu/'],
        ['label' => 'Data Siswa', 'url' => BASE_URL . '/admin/siswa.php', 'match' => '/admin/siswa.php'],
        ['label' => 'Jenis Surat', 'url' => BASE_URL . '/admin/jenis-surat.php', 'match' => '/admin/jenis-surat.php'],
        ['label' => 'Laporan', 'url' => BASE_URL . '/admin/laporan.php', 'match' => '/admin/laporan.php'],
    ],
    'pejabat' => [
        ['label' => 'Dashboard', 'url' => BASE_URL . '/pejabat/dashboard.php', 'match' => '/pejabat/dashboard.php'],
        ['label' => 'Persetujuan Surat', 'url' => BASE_URL . '/pejabat/persetujuan.php', 'match' => '/pejabat/persetujuan.php'],
    ],
    'admin' => [
        ['label' => 'Master Siswa', 'url' => BASE_URL . '/admin/siswa.php', 'match' => '/admin/siswa.php'],
        ['label' => 'Kelola Pengguna', 'url' => BASE_URL . '/admin/users.php', 'match' => '/admin/users.php'],
        ['label' => 'Jenis Surat', 'url' => BASE_URL . '/admin/jenis-surat.php', 'match' => '/admin/jenis-surat.php'],
        ['label' => 'Antrean TU', 'url' => BASE_URL . '/tu/daftar-pengajuan.php', 'match' => '/tu/'],
        ['label' => 'Laporan', 'url' => BASE_URL . '/admin/laporan.php', 'match' => '/admin/laporan.php'],
    ],
    default => [],
};

$initials = '';
foreach (explode(' ', trim($userNama)) as $part) {
    if ($part !== '') {
        $initials .= strtoupper(mb_substr($part, 0, 1));
    }
    if (strlen($initials) >= 2) break;
}
if ($initials === '') $initials = 'U';
?>
<header class="top-navbar">
    <div class="nav-container">
        <a href="<?= e(dashboard_url_by_role($role)) ?>" class="nav-brand">
            <?php if ($hasLogo): ?>
                <img src="<?= BASE_URL ?>/assets/img/logo-sekolah.png" alt="Logo" class="nav-brand-logo">
            <?php else: ?>
                <span class="nav-brand-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                </span>
            <?php endif; ?>
            <div>
                <div class="nav-brand-title">E-Surat Siswa</div>
                <div class="nav-brand-sub"><?= e(INSTANSI_NAMA) ?></div>
            </div>
        </a>

        <nav class="nav-menu">
            <?php foreach ($menus as $m):
                $isActive = str_contains($currentUri, $m['match']);
                if ($m['match'] === '/tu/' && str_contains($currentUri, '/tu/dashboard.php')) {
                    $isActive = false;
                }
            ?>
                <a href="<?= e($m['url']) ?>" class="top-nav-link <?= $isActive ? 'active' : '' ?>">
                    <?= e($m['label']) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="nav-user-area">
            <div class="nav-profile">
                <div class="avatar-circle"><?= e($initials) ?></div>
                <div class="nav-profile-info">
                    <span class="nav-profile-name"><?= e($userNama) ?></span>
                    <span class="nav-profile-role"><?= e($roleLabel) ?></span>
                </div>
            </div>
            <a href="<?= BASE_URL ?>/logout.php" class="btn-logout" title="Keluar dari sistem">Keluar</a>
        </div>
    </div>
</header>