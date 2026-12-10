<?php
require_once __DIR__ . '/../config/auth.php';
require_role(['siswa']);

$userId  = (int)$_SESSION['user_id'];
$siswaId = (int)$_SESSION['siswa_id'];

$stmtSiswa = $pdo->prepare("SELECT * FROM siswa WHERE id = :id LIMIT 1");
$stmtSiswa->execute(['id' => $siswaId]);
$siswa = $stmtSiswa->fetch();

if (!$siswa) {
    die('Data master siswa tidak ditemukan. Hubungi Tata Usaha.');
}

$jenisList = $pdo->query("SELECT * FROM jenis_surat WHERE is_active = 1 ORDER BY nama_surat ASC")->fetchAll();

$editData = null;
if (!empty($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmtEdit = $pdo->prepare("
        SELECT * FROM pengajuan_surat
        WHERE id = :id AND user_id = :uid AND status = 'Perlu Perbaikan'
        LIMIT 1
    ");
    $stmtEdit->execute(['id' => $editId, 'uid' => $userId]);
    $editData = $stmtEdit->fetch();

    if (!$editData) {
        set_flash('error', 'Pengajuan tidak ditemukan atau tidak dalam status Perlu Perbaikan.');
        header('Location: ' . BASE_URL . '/siswa/dashboard.php');
        exit;
    }
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $editData ? 'Perbaiki Pengajuan' : 'Ajukan Surat' ?> — <?= e(INSTANSI_NAMA) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<main class="page-shell">
    <div class="page-header">
        <div>
            <h1 class="page-title"><?= $editData ? 'Perbaiki Pengajuan (' . e($editData['kode_registrasi']) . ')' : 'Buat Pengajuan Surat Baru' ?></h1>
            <p class="text-muted">Lengkapi informasi keperluan surat dan unggah berkas pendukung yang dipersyaratkan.</p>
        </div>
        <a href="<?= BASE_URL ?>/siswa/dashboard.php" class="btn btn-outline">Kembali ke Dashboard</a>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
            <?= e($flash['message']) ?>
        </div>
    <?php endif; ?>

    <?php if ($editData && !empty($editData['catatan_tu'])): ?>
        <div class="alert alert-error">
            <strong>Catatan Perbaikan dari Staf TU:</strong><br>
            <?= nl2br(e($editData['catatan_tu'])) ?>
        </div>
    <?php endif; ?>

    <div class="split-workspace">
        <div class="card">
            <form action="<?= BASE_URL ?>/proses/pengajuan-simpan.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <?php if ($editData): ?>
                    <input type="hidden" name="edit_id" value="<?= (int)$editData['id'] ?>">
                <?php endif; ?>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                    <div class="form-group">
                        <label class="form-label">Nama Lengkap Pemohon</label>
                        <input type="text" class="form-control" value="<?= e($siswa['nama']) ?>" readonly>
                    </div>
                    <div class="form-group">
                        <label class="form-label">NIS / NISN</label>
                        <input type="text" class="form-control" value="<?= e($siswa['nis']) ?> / <?= e($siswa['nisn']) ?>" readonly>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                    <div class="form-group">
                        <label class="form-label">Kelas & Kompetensi</label>
                        <input type="text" class="form-control" value="<?= e($siswa['kelas']) ?> — <?= e($siswa['jurusan']) ?>" readonly>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tanggal Pengajuan</label>
                        <input type="text" class="form-control" value="<?= date('d F Y') ?>" readonly>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="jenis_surat_id">Jenis Layanan Surat *</label>
                    <select id="jenis_surat_id" name="jenis_surat_id" class="form-control" required>
                        <option value="">-- Pilih Jenis Surat --</option>
                        <?php foreach ($jenisList as $j): ?>
                            <option value="<?= (int)$j['id'] ?>"
                                data-syarat="<?= e($j['keterangan_syarat']) ?>"
                                <?= ($editData && (int)$editData['jenis_surat_id'] === (int)$j['id']) ? 'selected' : '' ?>>
                                <?= e($j['nama_surat']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div id="info-syarat" class="alert alert-success" style="display:none;margin-top:0.65rem;margin-bottom:0;font-size:13px;"></div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="keperluan">Keperluan / Tujuan Pengajuan *</label>
                    <textarea id="keperluan" name="keperluan" rows="4" class="form-control" placeholder="Tuliskan keperluan surat secara jelas (contoh: Persyaratan pendaftaran seleksi masuk perguruan tinggi negeri / Pengajuan tempat PKL)..." required><?= e($editData['keperluan'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label" for="lampiran">
                        Unggah Berkas Persyaratan (PDF, JPG, PNG — Maks. 2 MB) <?= $editData ? '(Kosongkan jika tidak mengubah berkas)' : '' ?>
                    </label>
                    <input type="file" id="lampiran" name="lampiran" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                    <?php if ($editData && !empty($editData['lampiran'])): ?>
                        <div style="margin-top:0.45rem;font-size:12.5px;">
                            Berkas terunggah saat ini: <a href="<?= BASE_URL ?>/proses/lihat-berkas.php?id=<?= (int)$editData['id'] ?>" target="_blank" style="color:var(--primary);font-weight:600;">Lihat dokumen</a>
                        </div>
                    <?php endif; ?>
                </div>

                <div style="display:flex;gap:0.75rem;margin-top:1.5rem;">
                    <button type="submit" class="btn btn-primary">
                        <?= $editData ? 'Kirim Ulang Perbaikan' : 'Kirim Permohonan Surat' ?>
                    </button>
                    <a href="<?= BASE_URL ?>/siswa/dashboard.php" class="btn btn-outline">Batal</a>
                </div>
            </form>
        </div>

        <aside class="detail-panel">
            <div class="detail-header">
                <div>
                    <div class="meta-item-label">Panduan Layanan</div>
                    <h3 style="font-size:1.05rem;margin-top:0.15rem;">Alur Penerbitan Surat</h3>
                </div>
            </div>

            <div class="v-timeline">
                <div class="v-step active">
                    <div class="v-step-dot">1</div>
                    <div class="v-step-title">Pengisian Form & Berkas</div>
                    <div class="v-step-desc">Pilih jenis surat yang sesuai dan unggah dokumen syarat dalam format PDF, JPG, atau PNG (maksimal 2 MB).</div>
                </div>
                <div class="v-step">
                    <div class="v-step-dot">2</div>
                    <div class="v-step-title">Verifikasi Staf Tata Usaha</div>
                    <div class="v-step-desc">Petugas TU memeriksa validitas data dan kelengkapan lampiran. Jika kurang lengkap, surat dikembalikan untuk diperbaiki.</div>
                </div>
                <div class="v-step">
                    <div class="v-step-dot">3</div>
                    <div class="v-step-title">Persetujuan & Nomor Resmi</div>
                    <div class="v-step-desc">Setelah disetujui Kepala Sekolah, nomor surat resmi terbit otomatis dan dokumen PDF dapat langsung diunduh.</div>
                </div>
            </div>
        </aside>
    </div>
</main>

<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>