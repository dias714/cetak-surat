<?php
require_once __DIR__ . '/../config/auth.php';
require_role(['siswa']);

$userId  = (int)$_SESSION['user_id'];
$siswaId = (int)$_SESSION['siswa_id'];

// Profil siswa
$stmtSiswa = $pdo->prepare("SELECT * FROM siswa WHERE id = :id LIMIT 1");
$stmtSiswa->execute(['id' => $siswaId]);
$siswa = $stmtSiswa->fetch();

// Statistik KPI siswa
$stmtStat = $pdo->prepare("
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status IN ('Menunggu Verifikasi TU', 'Diverifikasi TU') THEN 1 ELSE 0 END) AS menunggu,
        SUM(CASE WHEN status = 'Perlu Perbaikan' THEN 1 ELSE 0 END) AS perbaikan,
        SUM(CASE WHEN status = 'Disetujui' THEN 1 ELSE 0 END) AS disetujui,
        SUM(CASE WHEN status IN ('Ditolak TU', 'Ditolak Pejabat') THEN 1 ELSE 0 END) AS ditolak
    FROM pengajuan_surat
    WHERE user_id = :uid
");
$stmtStat->execute(['uid' => $userId]);
$stat = $stmtStat->fetch();

// Filter tab status
$tab = $_GET['tab'] ?? 'semua';
$whereTab = '';
if ($tab === 'proses') {
    $whereTab = "AND p.status IN ('Menunggu Verifikasi TU', 'Diverifikasi TU')";
} elseif ($tab === 'perbaikan') {
    $whereTab = "AND p.status = 'Perlu Perbaikan'";
} elseif ($tab === 'disetujui') {
    $whereTab = "AND p.status = 'Disetujui'";
} elseif ($tab === 'ditolak') {
    $whereTab = "AND p.status IN ('Ditolak TU', 'Ditolak Pejabat')";
}

$stmtList = $pdo->prepare("
    SELECT p.*, n.nomor_lengkap, n.tanggal_terbit
    FROM pengajuan_surat p
    LEFT JOIN nomor_surat n ON n.pengajuan_id = p.id
    WHERE p.user_id = :uid {$whereTab}
    ORDER BY p.tanggal_pengajuan DESC
");
$stmtList->execute(['uid' => $userId]);
$list = $stmtList->fetchAll();

// Pilih item aktif untuk panel kanan (?id= atau item teratas)
$selectedId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$selected   = null;
if (!empty($list)) {
    foreach ($list as $item) {
        if ((int)$item['id'] === $selectedId) {
            $selected = $item;
            break;
        }
    }
    if (!$selected) {
        $selected = $list[0];
    }
}

$flash = get_flash();

function siswa_badge_class(string $status): string {
    return match ($status) {
        'Disetujui'       => 'badge-success',
        'Perlu Perbaikan' => 'badge-warning',
        'Ditolak TU', 'Ditolak Pejabat' => 'badge-danger',
        default           => 'badge-info',
    };
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Siswa — <?= e(INSTANSI_NAMA) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<main class="page-shell">
    <div class="page-header">
        <div>
            <h1 class="page-title">Halo, <?= e($siswa['nama'] ?? $_SESSION['nama']) ?></h1>
            <p class="text-muted">NIS <?= e($siswa['nis'] ?? '-') ?> &bull; Kelas <?= e($siswa['kelas'] ?? '-') ?> &bull; <?= e($siswa['jurusan'] ?? '-') ?></p>
        </div>
        <a href="<?= BASE_URL ?>/siswa/pengajuan.php" class="btn btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Ajukan Surat Baru
        </a>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
            <?= e($flash['message']) ?>
        </div>
    <?php endif; ?>

    <?php if ((int)$stat['perbaikan'] > 0): ?>
        <div class="alert alert-error">
            Terdapat <strong><?= (int)$stat['perbaikan'] ?> pengajuan</strong> berstatus <strong>Perlu Perbaikan</strong>. Klik pengajuan terkait untuk melihat catatan TU dan mengirim ulang berkas.
        </div>
    <?php endif; ?>

    <!-- 4 KPI STAT CARDS -->
    <div class="stats-grid">
        <div class="stat-card">
            <div>
                <div class="stat-label">Total Pengajuan</div>
                <div class="stat-value"><?= (int)$stat['total'] ?></div>
            </div>
            <div class="stat-icon blue">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Sedang Diproses</div>
                <div class="stat-value"><?= (int)$stat['menunggu'] ?></div>
            </div>
            <div class="stat-icon amber">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Disetujui & Terbit</div>
                <div class="stat-value"><?= (int)$stat['disetujui'] ?></div>
            </div>
            <div class="stat-icon green">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Perbaikan / Ditolak</div>
                <div class="stat-value"><?= (int)$stat['perbaikan'] + (int)$stat['ditolak'] ?></div>
            </div>
            <div class="stat-icon red">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            </div>
        </div>
    </div>

    <!-- SPLIT-VIEW MASTER-DETAIL -->
    <div class="split-workspace">
        <!-- KOLOM KIRI: DAFTAR PENGAJUAN -->
        <div class="card" style="margin-bottom:0;">
            <div class="toolbar-row">
                <div class="filter-tabs">
                    <a href="?tab=semua" class="filter-tab <?= $tab === 'semua' ? 'active' : '' ?>">Semua</a>
                    <a href="?tab=proses" class="filter-tab <?= $tab === 'proses' ? 'active' : '' ?>">Diproses</a>
                    <a href="?tab=perbaikan" class="filter-tab <?= $tab === 'perbaikan' ? 'active' : '' ?>">Perbaikan</a>
                    <a href="?tab=disetujui" class="filter-tab <?= $tab === 'disetujui' ? 'active' : '' ?>">Disetujui</a>
                    <a href="?tab=ditolak" class="filter-tab <?= $tab === 'ditolak' ? 'active' : '' ?>">Ditolak</a>
                </div>

                <div class="search-input-wrap">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="text" id="live-table-search" placeholder="Cari kode atau jenis surat...">
                </div>
            </div>

            <div class="table-wrap">
                <table id="searchable-table">
                    <thead>
                        <tr>
                            <th>Kode Registrasi</th>
                            <th>Jenis Surat</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($list)): ?>
                        <tr>
                            <td colspan="5" class="text-muted" style="text-align:center;padding:2.25rem;">
                                Tidak ada data pengajuan pada kategori ini.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($list as $row):
                            $isSelected = $selected && (int)$selected['id'] === (int)$row['id'];
                            $searchKey  = strtolower($row['kode_registrasi'] . ' ' . $row['jenis_surat'] . ' ' . $row['status']);
                        ?>
                            <tr class="<?= $isSelected ? 'row-selected' : '' ?>" data-search="<?= e($searchKey) ?>">
                                <td>
                                    <strong><?= e($row['kode_registrasi']) ?></strong>
                                    <?php if ($row['nomor_lengkap']): ?>
                                        <div style="margin-top:2px;"><code><?= e($row['nomor_lengkap']) ?></code></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="font-weight:600;"><?= e($row['jenis_surat']) ?></div>
                                    <small class="text-muted"><?= e(mb_strimwidth($row['keperluan'], 0, 48, '...')) ?></small>
                                </td>
                                <td><?= date('d M Y', strtotime($row['tanggal_pengajuan'])) ?></td>
                                <td><span class="badge <?= siswa_badge_class($row['status']) ?>"><?= e($row['status']) ?></span></td>
                                <td>
                                    <a href="?tab=<?= e($tab) ?>&id=<?= (int)$row['id'] ?>" class="btn <?= $isSelected ? 'btn-primary' : 'btn-outline' ?> btn-sm">
                                        Pratinjau
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- KOLOM KANAN: PANEL DETAIL & ALUR PERSETUJUAN -->
        <aside class="detail-panel">
            <?php if (!$selected): ?>
                <div style="text-align:center;padding:2.5rem 1rem;">
                    <h3 style="margin-bottom:0.4rem;">Belum Ada Pengajuan</h3>
                    <p class="text-muted" style="margin-bottom:1.25rem;">Mulai ajukan surat keterangan atau rekomendasi melalui tombol di bawah.</p>
                    <a href="<?= BASE_URL ?>/siswa/pengajuan.php" class="btn btn-primary btn-sm">+ Ajukan Surat Pertama</a>
                </div>
            <?php else:
                $st = $selected['status'];
                $step1 = 'done';
                $step2 = in_array($st, ['Diverifikasi TU', 'Disetujui', 'Ditolak Pejabat'], true)
                    ? 'done'
                    : ($st === 'Ditolak TU' ? 'rejected' : 'active');
                $step3 = $st === 'Disetujui'
                    ? 'done'
                    : ($st === 'Ditolak Pejabat' ? 'rejected' : ($st === 'Diverifikasi TU' ? 'active' : ''));
            ?>
                <div class="detail-header">
                    <div>
                        <div class="meta-item-label">Detail Permohonan</div>
                        <h3 style="font-size:1.1rem;margin-top:0.15rem;"><?= e($selected['kode_registrasi']) ?></h3>
                    </div>
                    <span class="badge <?= siswa_badge_class($st) ?>"><?= e($st) ?></span>
                </div>

                <div class="detail-meta-grid">
                    <div>
                        <div class="meta-item-label">Jenis Surat</div>
                        <div class="meta-item-value"><?= e($selected['jenis_surat']) ?></div>
                    </div>
                    <div>
                        <div class="meta-item-label">Tanggal Ajuan</div>
                        <div class="meta-item-value"><?= date('d/m/Y H:i', strtotime($selected['tanggal_pengajuan'])) ?></div>
                    </div>
                    <div style="grid-column:1 / -1;">
                        <div class="meta-item-label">Keperluan</div>
                        <div style="font-size:13px;color:var(--text-secondary);margin-top:0.2rem;"><?= nl2br(e($selected['keperluan'])) ?></div>
                    </div>
                    <?php if ($selected['nomor_lengkap']): ?>
                        <div style="grid-column:1 / -1;">
                            <div class="meta-item-label">Nomor Surat Resmi</div>
                            <div style="margin-top:0.25rem;"><code><?= e($selected['nomor_lengkap']) ?></code></div>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($selected['catatan_tu'])): ?>
                    <div class="alert <?= $st === 'Perlu Perbaikan' || $st === 'Ditolak TU' ? 'alert-error' : 'alert-success' ?>" style="padding:0.75rem 0.9rem;font-size:12.5px;">
                        <strong>Catatan Tata Usaha:</strong><br><?= nl2br(e($selected['catatan_tu'])) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($selected['catatan_pejabat'])): ?>
                    <div class="alert <?= $st === 'Ditolak Pejabat' ? 'alert-error' : 'alert-success' ?>" style="padding:0.75rem 0.9rem;font-size:12.5px;">
                        <strong>Catatan Kepala Sekolah:</strong><br><?= nl2br(e($selected['catatan_pejabat'])) ?>
                    </div>
                <?php endif; ?>

                <!-- VERTICAL APPROVAL STEPPER -->
                <div class="meta-item-label">Progres Persetujuan</div>
                <div class="v-timeline">
                    <div class="v-step <?= $step1 ?>">
                        <div class="v-step-dot">&#10003;</div>
                        <div class="v-step-title">Permohonan Dikirim</div>
                        <div class="v-step-desc">Diterima sistem pada <?= date('d/m/Y H:i', strtotime($selected['tanggal_pengajuan'])) ?></div>
                    </div>
                    <div class="v-step <?= $step2 ?>">
                        <div class="v-step-dot"><?= $step2 === 'done' ? '&#10003;' : ($step2 === 'rejected' ? '!' : '2') ?></div>
                        <div class="v-step-title">Verifikasi Staf Tata Usaha</div>
                        <div class="v-step-desc">
                            <?= $step2 === 'done' ? 'Berkas lengkap & diteruskan ke Kepala Sekolah' : ($st === 'Perlu Perbaikan' ? 'Menunggu revisi berkas dari siswa' : ($step2 === 'rejected' ? 'Ditolak pada tahap verifikasi TU' : 'Pemeriksaan kelengkapan persyaratan')) ?>
                        </div>
                    </div>
                    <div class="v-step <?= $step3 ?>">
                        <div class="v-step-dot"><?= $step3 === 'done' ? '&#10003;' : ($step3 === 'rejected' ? '!' : '3') ?></div>
                        <div class="v-step-title">Persetujuan & Nomor Surat</div>
                        <div class="v-step-desc">
                            <?= $st === 'Disetujui' ? 'Disetujui & siap dicetak dalam format PDF' : ($step3 === 'rejected' ? 'Ditolak oleh Pejabat' : 'Menunggu persetujuan Kepala Sekolah') ?>
                        </div>
                    </div>
                </div>

                <!-- LAMPIRAN BERKAS -->
                <div class="attachment-card">
                    <div class="attachment-info">
                        <div class="attachment-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                        </div>
                        <div>
                            <div style="font-size:12.5px;font-weight:700;">Lampiran Persyaratan</div>
                            <div class="text-muted" style="font-size:11.5px;"><?= $selected['lampiran'] ? 'Berkas terunggah' : 'Tidak ada berkas' ?></div>
                        </div>
                    </div>
                    <?php if ($selected['lampiran']): ?>
                        <a href="<?= BASE_URL ?>/proses/lihat-berkas.php?id=<?= (int)$selected['id'] ?>" target="_blank" class="btn btn-outline btn-sm">Buka File</a>
                    <?php endif; ?>
                </div>

                <!-- TOMBOL AKSI KONTEKSTUAL -->
                <div style="display:flex;flex-direction:column;gap:0.55rem;">
                    <?php if ($st === 'Disetujui'): ?>
                        <a href="<?= BASE_URL ?>/surat/preview.php?id=<?= (int)$selected['id'] ?>" class="btn btn-success w-100">Preview & Download PDF Surat</a>
                    <?php elseif ($st === 'Perlu Perbaikan'): ?>
                        <a href="<?= BASE_URL ?>/siswa/pengajuan.php?edit=<?= (int)$selected['id'] ?>" class="btn btn-warning w-100">Perbaiki & Kirim Ulang Pengajuan</a>
                    <?php endif; ?>
                    <a href="<?= BASE_URL ?>/siswa/detail.php?id=<?= (int)$selected['id'] ?>" class="btn btn-outline w-100">Lihat Log Riwayat Lengkap</a>
                </div>
            <?php endif; ?>
        </aside>
    </div>
</main>

<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>