<?php
require_once __DIR__ . '/../config/auth.php';
require_role(['admin', 'tu']);

// Deteksi nama kolom kode surat pada tabel jenis_surat secara dinamis
$jsCols  = $pdo->query("SHOW COLUMNS FROM jenis_surat")->fetchAll(PDO::FETCH_COLUMN);
$kodeCol = in_array('kode_surat', $jsCols, true)
    ? 'kode_surat'
    : (in_array('kode_klasifikasi', $jsCols, true) ? 'kode_klasifikasi' : null);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tokenSesi = csrf_token();
    if ($tokenSesi === '' || !hash_equals($tokenSesi, $_POST['csrf_token'] ?? '')) {
        die('Token CSRF tidak valid.');
    }

$action = $_POST['action'] ?? '';

try {
    if ($action === 'save') {
        $id        = (int)($_POST['id'] ?? 0);
        $kodeSurat = trim($_POST['kode_surat'] ?? '421.5');
        $namaSurat = trim($_POST['nama_surat'] ?? '');
        $syarat    = trim($_POST['keterangan_syarat'] ?? '');
        $isActive  = isset($_POST['is_active']) ? 1 : 0;

        if ($namaSurat === '') {
            throw new RuntimeException('Nama jenis surat wajib diisi.');
        }

        if ($id > 0) {
            if ($kodeCol) {
                $pdo->prepare("UPDATE jenis_surat SET {$kodeCol} = :kode, nama_surat = :nama, keterangan_syarat = :syarat, is_active = :act WHERE id = :id")
                    ->execute(['kode' => $kodeSurat, 'nama' => $namaSurat, 'syarat' => $syarat, 'act' => $isActive, 'id' => $id]);
            } else {
                $pdo->prepare("UPDATE jenis_surat SET nama_surat = :nama, keterangan_syarat = :syarat, is_active = :act WHERE id = :id")
                    ->execute(['nama' => $namaSurat, 'syarat' => $syarat, 'act' => $isActive, 'id' => $id]);
            }
            set_flash('success', 'Jenis surat berhasil diperbarui.');
        } else {
            if ($kodeCol) {
                $pdo->prepare("INSERT INTO jenis_surat ({$kodeCol}, nama_surat, keterangan_syarat, is_active) VALUES (:kode, :nama, :syarat, :act)")
                    ->execute(['kode' => $kodeSurat, 'nama' => $namaSurat, 'syarat' => $syarat, 'act' => $isActive]);
            } else {
                $pdo->prepare("INSERT INTO jenis_surat (nama_surat, keterangan_syarat, is_active) VALUES (:nama, :syarat, :act)")
                    ->execute(['nama' => $namaSurat, 'syarat' => $syarat, 'act' => $isActive]);
            }
            set_flash('success', 'Jenis surat baru berhasil ditambahkan.');
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $cek = $pdo->prepare("SELECT COUNT(*) FROM pengajuan_surat WHERE jenis_surat_id = :id");
        $cek->execute(['id' => $id]);
        if ((int)$cek->fetchColumn() > 0) {
            throw new RuntimeException('Jenis surat sudah memiliki riwayat pengajuan. Nonaktifkan statusnya saja tanpa menghapus.');
        }
        $pdo->prepare("DELETE FROM jenis_surat WHERE id = :id")->execute(['id' => $id]);
        set_flash('success', 'Jenis surat berhasil dihapus.');
    }
} catch (Throwable $e) {
    set_flash('error', $e->getMessage());
}

header('Location: ' . BASE_URL . '/admin/jenis-surat.php');
exit;
}


$list = $pdo->query("
    SELECT j.*, (SELECT COUNT(*) FROM pengajuan_surat p WHERE p.jenis_surat_id = j.id) AS total_dipakai
    FROM jenis_surat j
    ORDER BY j.is_active DESC, j.nama_surat ASC
")->fetchAll();

$editData = null;
if (!empty($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    foreach ($list as $item) {
        if ((int)$item['id'] === $editId) {
            $editData = $item;
            break;
        }
    }
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Master Jenis Surat — <?= e(INSTANSI_NAMA) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>

<body>

    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

    <main class="page-shell">
        <div class="page-header">
            <div>
                <h1 class="page-title">Katalog Jenis Layanan Surat</h1>
                <p class="text-muted">Atur daftar surat yang dapat diajukan siswa beserta persyaratan lampiran dokumennya.</p>
            </div>
            <?php if ($editData): ?>
                <a href="<?= BASE_URL ?>/admin/jenis-surat.php" class="btn btn-primary">+ Tambah Jenis Surat</a>
            <?php endif; ?>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <div class="split-workspace">
            <!-- KOLOM KIRI: DAFTAR JENIS SURAT -->
            <div class="card" style="margin-bottom:0;">
                <div class="toolbar-row">
                    <h3 style="font-size:1rem;">Daftar Layanan Surat (<?= count($list) ?>)</h3>
                    <div class="search-input-wrap">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <circle cx="11" cy="11" r="8" />
                            <line x1="21" y1="21" x2="16.65" y2="16.65" />
                        </svg>
                        <input type="text" id="live-table-search" placeholder="Cari nama atau kode surat...">
                    </div>
                </div>

                <div class="table-wrap">
                    <table id="searchable-table">
                        <thead>
                            <tr>
                                <?php if ($kodeCol): ?><th>Kode</th><?php endif; ?>
                                <th>Nama Layanan Surat</th>
                                <th>Persyaratan Berkas</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($list)): ?>
                                <tr>
                                    <td colspan="5" class="text-muted" style="text-align:center;padding:2rem;">Belum ada jenis surat terdaftar.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($list as $row):
                                    $isEdit = $editData && (int)$editData['id'] === (int)$row['id'];
                                    $kodeVal = $kodeCol ? ($row[$kodeCol] ?? '-') : '';
                                    $searchKey = strtolower($kodeVal . ' ' . $row['nama_surat'] . ' ' . $row['keterangan_syarat']);
                                ?>
                                    <tr class="<?= $isEdit ? 'row-selected' : '' ?>" data-search="<?= e($searchKey) ?>">
                                        <?php if ($kodeCol): ?>
                                            <td><code><?= e($kodeVal) ?></code></td>
                                        <?php endif; ?>
                                        <td>
                                            <div style="font-weight:700;"><?= e($row['nama_surat']) ?></div>
                                            <small class="text-muted">Digunakan <?= (int)$row['total_dipakai'] ?> kali</small>
                                        </td>
                                        <td style="font-size:12.5px;color:var(--text-secondary);max-width:320px;">
                                            <?= e($row['keterangan_syarat'] ?: '-') ?>
                                        </td>
                                        <td>
                                            <?php if ((int)$row['is_active'] === 1): ?>
                                                <span class="badge badge-success">Aktif</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">Nonaktif</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="display:flex;gap:0.35rem;">
                                            <a href="?edit=<?= (int)$row['id'] ?>" class="btn <?= $isEdit ? 'btn-primary' : 'btn-outline' ?> btn-sm">Edit</a>
                                            <?php if ((int)$row['total_dipakai'] === 0): ?>
                                                <form method="POST" onsubmit="return confirm('Hapus jenis surat ini?')">
                                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- KOLOM KANAN: FORM TAMBAH / EDIT JENIS SURAT -->
            <aside class="detail-panel">
                <div class="detail-header">
                    <div>
                        <div class="meta-item-label"><?= $editData ? 'Ubah Layanan' : 'Layanan Baru' ?></div>
                        <h3 style="font-size:1.05rem;margin-top:0.15rem;"><?= $editData ? e($editData['nama_surat']) : 'Tambah Jenis Surat' ?></h3>
                    </div>
                    <?php if ($editData): ?>
                        <a href="<?= BASE_URL ?>/admin/jenis-surat.php" class="btn btn-outline btn-sm">Batal</a>
                    <?php endif; ?>
                </div>

                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="save">
                    <?php if ($editData): ?>
                        <input type="hidden" name="id" value="<?= (int)$editData['id'] ?>">
                    <?php endif; ?>

                    <?php if ($kodeCol): ?>
                        <div class="form-group">
                            <label class="form-label">Kode Klasifikasi Surat</label>
                            <input type="text" name="kode_surat" class="form-control" value="<?= e($editData[$kodeCol] ?? '421.5') ?>" placeholder="contoh: 421.5 / 422">
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label class="form-label">Nama Jenis Surat *</label>
                        <input type="text" name="nama_surat" class="form-control" value="<?= e($editData['nama_surat'] ?? '') ?>" placeholder="contoh: Surat Keterangan Aktif Sekolah" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Keterangan Syarat Dokumen</label>
                        <textarea name="keterangan_syarat" rows="3" class="form-control" placeholder="Tuliskan berkas yang wajib diunggah siswa..."><?= e($editData['keterangan_syarat'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group">
                        <label style="display:flex;align-items:center;gap:0.55rem;cursor:pointer;font-weight:600;font-size:13.5px;">
                            <?php $isChecked = (!$editData || (int)$editData['is_active'] === 1) ? 'checked="checked"' : ''; ?>
                            <input type="checkbox" name="is_active" value="1" <?= $isChecked ?> style="width:16px;height:16px;"> Tampilkan pada formulir pengajuan siswa
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        <?= $editData ? 'Simpan Perubahan' : 'Tambah Jenis Surat' ?>
                    </button>
                </form>
            </aside>
        </div>
    </main>

    <script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>

</html>