<?php
require_once __DIR__ . '/../config/auth.php';
require_role(['siswa', 'tu', 'pejabat', 'admin']);

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT p.*, s.nama AS nama_siswa, s.nis, s.nisn, s.tempat_lahir, s.tanggal_lahir,
           s.kelas, s.jurusan, s.alamat, n.nomor_lengkap, n.tanggal_terbit
    FROM pengajuan_surat p
    JOIN users u ON u.id = p.user_id
    LEFT JOIN siswa s ON s.id = u.siswa_id
    JOIN nomor_surat n ON n.pengajuan_id = p.id
    WHERE p.id = :id AND p.status = 'Disetujui'
    LIMIT 1
");
$stmt->execute(['id' => $id]);
$surat = $stmt->fetch();

if (!$surat) {
    http_response_code(404);
    exit('Surat tidak ditemukan.');
}

if ($_SESSION['role'] === 'siswa' && (int)$surat['user_id'] !== (int)$_SESSION['user_id']) {
    http_response_code(403);
    exit('Akses ditolak.');
}

function tgl_indo_cetak(string $dateStr): string {
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $ts = strtotime($dateStr);
    return date('j', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

$logoPath = __DIR__ . '/../assets/img/logo-sekolah.png';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= e($surat['kode_registrasi']) ?> - <?= e($surat['jenis_surat']) ?></title>
    <style>
        @page { size: A4; margin: 20mm 22mm; }
        body {
            font-family: 'Times New Roman', Times, serif;
            color: #000;
            font-size: 12pt;
            line-height: 1.55;
            margin: 0;
        }
        .kop-surat {
            display: flex;
            align-items: center;
            border-bottom: 3px double #000;
            padding-bottom: 10px;
            margin-bottom: 22px;
        }
        .kop-logo { width: 72px; height: 72px; object-fit: contain; margin-right: 16px; }
        .kop-teks { flex: 1; text-align: center; }
        .kop-teks h2 { font-size: 15pt; margin: 0; }
        .kop-teks p { font-size: 10.5pt; margin: 2px 0 0; }
        .judul-surat { text-align: center; margin: 18px 0 22px; }
        .judul-surat h3 { text-decoration: underline; font-size: 13pt; margin: 0 0 3px; text-transform: uppercase; }
        .tabel-identitas { margin: 14px 0 18px 24px; border-collapse: collapse; }
        .tabel-identitas td { padding: 3px 8px; vertical-align: top; }
        .ttd-box { width: 250px; margin-left: auto; margin-top: 40px; }
    </style>
</head>
<body onload="window.print()">
    <div class="kop-surat">
        <?php if (file_exists($logoPath)): ?>
            <img src="<?= BASE_URL ?>/assets/img/logo-sekolah.png" alt="Logo" class="kop-logo">
        <?php endif; ?>
        <div class="kop-teks">
            <div style="font-size:11pt;font-weight:bold;">YAYASAN PEMBINA LEMBAGA PENDIDIKAN PGRI</div>
            <h2><?= e(INSTANSI_NAMA) ?></h2>
            <p><?= e(INSTANSI_ALAMAT) ?> | Telp. (0352) 481234</p>
        </div>
    </div>

    <div class="judul-surat">
        <h3><?= e($surat['jenis_surat']) ?></h3>
        <div>Nomor: <?= e($surat['nomor_lengkap']) ?></div>
    </div>

    <p style="text-indent:32px;text-align:justify;">
        Yang bertanda tangan di bawah ini Kepala <?= e(INSTANSI_NAMA) ?>, menerangkan dengan sesungguhnya bahwa:
    </p>

    <table class="tabel-identitas">
        <tr><td style="width:170px;">Nama Lengkap</td><td>:</td><td><strong><?= e($surat['nama_siswa']) ?></strong></td></tr>
        <tr><td>NIS / NISN</td><td>:</td><td><?= e($surat['nis']) ?> / <?= e($surat['nisn']) ?></td></tr>
        <tr><td>Tempat, Tanggal Lahir</td><td>:</td><td><?= e($surat['tempat_lahir']) ?>, <?= tgl_indo_cetak($surat['tanggal_lahir']) ?></td></tr>
        <tr><td>Kelas / Kompetensi</td><td>:</td><td><?= e($surat['kelas']) ?> — <?= e($surat['jurusan']) ?></td></tr>
        <tr><td>Alamat</td><td>:</td><td><?= e($surat['alamat']) ?></td></tr>
    </table>

    <p style="text-indent:32px;text-align:justify;">
        Adalah benar peserta didik aktif pada <?= e(INSTANSI_NAMA) ?> Tahun Pelajaran <?= date('Y') ?>/<?= date('Y') + 1 ?>.
        Surat keterangan ini diterbitkan untuk keperluan: <strong><?= e($surat['keperluan']) ?></strong>.
    </p>

    <p style="text-indent:32px;text-align:justify;margin-top:12px;">
        Demikian surat ini dibuat dengan sebenarnya agar dapat dipergunakan sebagaimana mestinya.
    </p>

    <div class="ttd-box">
        <div><?= e(INSTANSI_KOTA) ?>, <?= tgl_indo_cetak($surat['tanggal_terbit']) ?></div>
        <div>Kepala Sekolah,</div>
        <div style="height:68px;"></div>
        <div style="font-weight:bold;text-decoration:underline;">Kepala <?= e(INSTANSI_NAMA) ?></div>
    </div>
</body>
</html>