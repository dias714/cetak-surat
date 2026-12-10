<?php
require_once __DIR__ . '/../config/auth.php';
if (!isset($pdo)) {
    require_once __DIR__ . '/../config/koneksi.php';
}

require_role(['siswa', 'tu', 'pejabat', 'admin']);

$autoPrint   = $autoPrint ?? (isset($_GET['print']) && $_GET['print'] === '1');
$pengajuanId = (int) ($_GET['id'] ?? 0);

if ($pengajuanId <= 0) {
    die('ID pengajuan surat tidak valid.');
}

$sessionUser  = $_SESSION['user'] ?? $_SESSION;
$role         = strtolower((string) ($sessionUser['role'] ?? $_SESSION['role'] ?? ''));
$userId       = (int) ($sessionUser['id'] ?? $_SESSION['user_id'] ?? 0);
$siswaIdSess  = (int) ($sessionUser['siswa_id'] ?? $_SESSION['siswa_id'] ?? 0);
$usernameSess = trim((string) ($sessionUser['username'] ?? $_SESSION['username'] ?? ''));

// Deteksi kolom relasi & tanggal pada tabel pengajuan_surat
$colsPengajuan = $pdo->query("SHOW COLUMNS FROM pengajuan_surat")->fetchAll(PDO::FETCH_COLUMN);

if (in_array('user_id', $colsPengajuan, true)) {
    $ownerCol = 'user_id';
} elseif (in_array('nis', $colsPengajuan, true)) {
    $ownerCol = 'nis';
} elseif (in_array('id_siswa', $colsPengajuan, true)) {
    $ownerCol = 'id_siswa';
} else {
    $ownerCol = 'siswa_id';
}

$dateCol = 'tanggal_pengajuan';
foreach (['tanggal_pengajuan', 'tgl_pengajuan', 'created_at', 'tanggal'] as $c) {
    if (in_array($c, $colsPengajuan, true)) {
        $dateCol = $c;
        break;
    }
}

// Ambil data pengajuan
$stmt = $pdo->prepare("SELECT * FROM pengajuan_surat WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $pengajuanId]);
$pengajuan = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$pengajuan) {
    die('Data pengajuan surat tidak ditemukan.');
}

// Ambil data siswa & akun pemohon
$siswa = [];
$userPemohon = [];

if ($ownerCol === 'user_id') {
    $stmtU = $pdo->prepare("SELECT * FROM users WHERE id = :uid LIMIT 1");
    $stmtU->execute([':uid' => (int) $pengajuan['user_id']]);
    $userPemohon = $stmtU->fetch(PDO::FETCH_ASSOC) ?: [];

    if (!empty($userPemohon['username'])) {
        $stmtS = $pdo->prepare("SELECT * FROM siswa WHERE nis = :nis LIMIT 1");
        $stmtS->execute([':nis' => $userPemohon['username']]);
        $siswa = $stmtS->fetch(PDO::FETCH_ASSOC) ?: [];
    }
} elseif ($ownerCol === 'nis') {
    $stmtS = $pdo->prepare("SELECT * FROM siswa WHERE nis = :nis LIMIT 1");
    $stmtS->execute([':nis' => $pengajuan['nis']]);
    $siswa = $stmtS->fetch(PDO::FETCH_ASSOC) ?: [];

    $stmtU = $pdo->prepare("SELECT * FROM users WHERE username = :nis LIMIT 1");
    $stmtU->execute([':nis' => $pengajuan['nis']]);
    $userPemohon = $stmtU->fetch(PDO::FETCH_ASSOC) ?: [];
} else {
    $sidVal = (int) ($pengajuan[$ownerCol] ?? 0);
    $stmtS = $pdo->prepare("SELECT * FROM siswa WHERE id = :sid LIMIT 1");
    $stmtS->execute([':sid' => $sidVal]);
    $siswa = $stmtS->fetch(PDO::FETCH_ASSOC) ?: [];

    if (!empty($siswa['nis'])) {
        $stmtU = $pdo->prepare("SELECT * FROM users WHERE username = :nis LIMIT 1");
        $stmtU->execute([':nis' => $siswa['nis']]);
        $userPemohon = $stmtU->fetch(PDO::FETCH_ASSOC) ?: [];
    }
}

// Validasi kepemilikan jika yang mengakses adalah role siswa
if ($role === 'siswa') {
    $isOwner = false;
    if ($ownerCol === 'user_id' && (int) $pengajuan['user_id'] === $userId) {
        $isOwner = true;
    } elseif ($ownerCol === 'nis' && (string) $pengajuan['nis'] === $usernameSess) {
        $isOwner = true;
    } elseif (in_array($ownerCol, ['siswa_id', 'id_siswa'], true)) {
        $targetSid = (int) ($pengajuan[$ownerCol] ?? 0);
        if (($siswaIdSess > 0 && $targetSid === $siswaIdSess) || (!empty($siswa['nis']) && $siswa['nis'] === $usernameSess)) {
            $isOwner = true;
        }
    }

    if (!$isOwner) {
        http_response_code(403);
        die('Anda tidak memiliki hak akses untuk mencetak surat ini.');
    }
}

// Ambil master jenis surat
$stmtJenis = $pdo->prepare("SELECT * FROM jenis_surat WHERE id = :jid LIMIT 1");
$stmtJenis->execute([':jid' => (int) ($pengajuan['jenis_surat_id'] ?? 0)]);
$jenisSurat = $stmtJenis->fetch(PDO::FETCH_ASSOC) ?: [];

// Pastikan surat sudah disetujui
if (($pengajuan['status'] ?? '') !== 'disetujui') {
    die('Surat belum dapat dicetak karena status pengajuan masih "' . htmlspecialchars((string) ($pengajuan['status'] ?? '-')) . '". Menunggu persetujuan Kepala Sekolah.');
}

function format_tanggal_indo(?string $tanggal): string
{
    if (empty($tanggal)) {
        return '-';
    }
    $ts = strtotime($tanggal);
    if ($ts === false) {
        return '-';
    }
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    return date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}

$namaSurat    = trim((string) ($jenisSurat['nama_surat'] ?? 'SURAT KETERANGAN'));
$nomorSurat   = trim((string) ($pengajuan['nomor_surat'] ?? '-'));
$namaSiswa    = trim((string) ($siswa['nama_siswa'] ?? $siswa['nama'] ?? $userPemohon['nama_lengkap'] ?? '-'));
$nis          = trim((string) ($siswa['nis'] ?? $userPemohon['username'] ?? '-'));
$nisn         = trim((string) ($siswa['nisn'] ?? ''));
$nisTampil    = $nisn !== '' ? "{$nis} / {$nisn}" : $nis;
$kelas        = trim((string) ($siswa['kelas'] ?? '-'));
$jurusan      = trim((string) ($siswa['jurusan'] ?? $siswa['kompetensi_keahlian'] ?? 'Rekayasa Perangkat Lunak'));
$tempatLahir  = trim((string) ($siswa['tempat_lahir'] ?? 'Ponorogo'));
$tanggalLahir = !empty($siswa['tanggal_lahir']) ? format_tanggal_indo($siswa['tanggal_lahir']) : '-';
$ttlTampil    = $tanggalLahir !== '-' ? "{$tempatLahir}, {$tanggalLahir}" : $tempatLahir;
$alamat       = trim((string) ($siswa['alamat'] ?? 'Kabupaten Ponorogo, Jawa Timur'));
$keperluan    = trim((string) ($pengajuan['keperluan'] ?? '-'));
$tglTerbitRaw = $pengajuan['tanggal_terbit'] ?? $pengajuan['updated_at'] ?? $pengajuan[$dateCol] ?? date('Y-m-d');
$tglTerbit    = format_tanggal_indo($tglTerbitRaw);

$kembaliUrl = '../index.php';
if ($role === 'siswa') {
    $kembaliUrl = '../siswa/detail.php?id=' . $pengajuanId;
} elseif ($role === 'tu') {
    $kembaliUrl = '../tu/verifikasi.php?status=semua&id=' . $pengajuanId;
} elseif ($role === 'pejabat') {
    $kembaliUrl = '../pejabat/persetujuan.php?status=disetujui&id=' . $pengajuanId;
} elseif ($role === 'admin') {
    $kembaliUrl = '../admin/laporan.php';
}

// Paragraf isi surat menyesuaikan jenis surat
$namaLower = mb_strtolower($namaSurat);
if (strpos($namaLower, 'pkl') !== false || strpos($namaLower, 'prakerin') !== false || strpos($namaLower, 'praktik') !== false) {
    $paragrafPembuka = 'Yang bertanda tangan di bawah ini Kepala SMK PGRI 2 Ponorogo menerangkan bahwa peserta didik berikut ini:';
    $paragrafPenutup = 'Adalah benar peserta didik aktif SMK PGRI 2 Ponorogo yang direkomendasikan untuk melaksanakan kegiatan Praktik Kerja Lapangan (PKL) sesuai dengan keperluan pengajuan: <strong>' . htmlspecialchars($keperluan) . '</strong>.';
} elseif (strpos($namaLower, 'kelakuan baik') !== false) {
    $paragrafPembuka = 'Yang bertanda tangan di bawah ini Kepala SMK PGRI 2 Ponorogo menerangkan dengan sesungguhnya bahwa:';
    $paragrafPenutup = 'Selama menjadi peserta didik di SMK PGRI 2 Ponorogo, yang bersangkutan berkelakuan baik, menaati tata tertib sekolah, dan tidak pernah terlibat pelanggaran hukum maupun narkoba. Surat keterangan ini diberikan untuk keperluan: <strong>' . htmlspecialchars($keperluan) . '</strong>.';
} elseif (strpos($namaLower, 'dispensasi') !== false) {
    $paragrafPembuka = 'Yang bertanda tangan di bawah ini Kepala SMK PGRI 2 Ponorogo memberikan izin/dispensasi kepada peserta didik:';
    $paragrafPenutup = 'Untuk mengikuti kegiatan sesuai dengan permohonan: <strong>' . htmlspecialchars($keperluan) . '</strong>. Demikian surat dispensasi ini diberikan untuk dipergunakan sebagaimana mestinya.';
} else {
    $paragrafPembuka = 'Yang bertanda tangan di bawah ini Kepala SMK PGRI 2 Ponorogo menerangkan dengan sesungguhnya bahwa:';
    $paragrafPenutup = 'Adalah benar-benar tercatat sebagai peserta didik aktif pada SMK PGRI 2 Ponorogo Tahun Pelajaran 2026/2027. Surat keterangan ini dibuat dan diberikan kepada yang bersangkutan untuk keperluan: <strong>' . htmlspecialchars($keperluan) . '</strong>.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak <?= htmlspecialchars($namaSurat) ?> - <?= htmlspecialchars($namaSiswa) ?></title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            background: #e2e8f0;
            font-family: "Times New Roman", Times, serif;
            color: #000000;
        }

        /* Bilah aksi di layar (hilang saat cetak PDF) */
        .print-toolbar {
            position: sticky;
            top: 0;
            z-index: 50;
            background: #0f172a;
            color: #ffffff;
            padding: 0.75rem 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.75rem;
            font-family: system-ui, -apple-system, sans-serif;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.2);
        }

        .print-toolbar-title {
            font-size: 0.92rem;
            font-weight: 600;
        }

        .print-toolbar-actions {
            display: flex;
            gap: 0.6rem;
        }

        .btn-tool {
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
        }

        .btn-tool-primary {
            background: #2563eb;
            color: #ffffff;
        }

        .btn-tool-primary:hover {
            background: #1d4ed8;
        }

        .btn-tool-secondary {
            background: #334155;
            color: #f8fafc;
        }

        .btn-tool-secondary:hover {
            background: #475569;
        }

        /* Lembar Kertas A4 */
        .sheet-a4 {
            width: 210mm;
            min-height: 297mm;
            margin: 18px auto 32px;
            padding: 16mm 20mm 18mm;
            background: #ffffff;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.14);
        }

        /* Kop Surat */
        .kop-surat {
            display: flex;
            align-items: center;
            gap: 14px;
            padding-bottom: 10px;
            border-bottom: 3px solid #000000;
            position: relative;
        }

        .kop-surat::after {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            bottom: -6px;
            border-bottom: 1px solid #000000;
        }

        .kop-logo {
            width: 78px;
            height: 78px;
            object-fit: contain;
            flex-shrink: 0;
        }

        .kop-text {
            flex: 1;
            text-align: center;
            line-height: 1.28;
        }

        .kop-text .yayasan {
            font-size: 11pt;
            font-weight: bold;
            letter-spacing: 0.3px;
        }

        .kop-text .sekolah {
            font-size: 16pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            margin: 2px 0;
        }

        .kop-text .kompetensi {
            font-size: 9.5pt;
            font-weight: bold;
        }

        .kop-text .alamat {
            font-size: 9pt;
            margin-top: 2px;
        }

        /* Judul & Nomor Surat */
        .judul-surat-wrap {
            text-align: center;
            margin: 26px 0 20px;
        }

        .judul-surat {
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
            text-decoration: underline;
            margin: 0;
        }

        .nomor-surat {
            font-size: 11pt;
            margin: 4px 0 0;
        }

        /* Isi Surat */
        .isi-surat {
            font-size: 11.5pt;
            line-height: 1.65;
            text-align: justify;
        }

        .tabel-biodata {
            width: 100%;
            border-collapse: collapse;
            margin: 12px 0 14px 18px;
            font-size: 11.5pt;
        }

        .tabel-biodata td {
            padding: 3px 4px;
            vertical-align: top;
        }

        .tabel-biodata td.label-col {
            width: 185px;
        }

        .tabel-biodata td.sep-col {
            width: 16px;
            text-align: center;
        }

        /* Tanda Tangan */
        .ttd-section {
            margin-top: 34px;
            display: flex;
            justify-content: flex-end;
        }

        .ttd-box {
            width: 265px;
            font-size: 11.5pt;
            line-height: 1.45;
        }

        .ttd-space {
            height: 68px;
            display: flex;
            align-items: center;
        }

        .ttd-stamp {
            display: inline-block;
            border: 1.5px solid #1d4ed8;
            color: #1d4ed8;
            font-family: system-ui, sans-serif;
            font-size: 8.5pt;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 4px;
            letter-spacing: 0.4px;
            opacity: 0.85;
        }

        .ttd-nama {
            font-weight: bold;
            text-decoration: underline;
        }

        @page {
            size: A4 portrait;
            margin: 0;
        }

        @media print {
            body {
                background: #ffffff;
            }
            .print-toolbar {
                display: none !important;
            }
            .sheet-a4 {
                margin: 0;
                box-shadow: none;
                width: 100%;
                min-height: auto;
            }
        }
    </style>
</head>
<body>
    <div class="print-toolbar">
        <div class="print-toolbar-title">
            Pratinjau Dokumen Resmi &bull; <?= htmlspecialchars($nomorSurat) ?>
        </div>
        <div class="print-toolbar-actions">
            <a href="<?= htmlspecialchars($kembaliUrl) ?>" class="btn-tool btn-tool-secondary">&larr; Kembali</a>
            <button type="button" onclick="window.print()" class="btn-tool btn-tool-primary">
                Cetak / Simpan PDF
            </button>
        </div>
    </div>

    <div class="sheet-a4">
        <header class="kop-surat">
            <img src="../assets/img/logo-smk.jpg" alt="Logo SMK PGRI 2 Ponorogo" class="kop-logo" onerror="this.style.display='none'">
            <div class="kop-text">
                <div class="yayasan">YAYASAN PEMBINA LEMBAGA PENDIDIKAN DASAR DAN MENENGAH PGRI</div>
                <div class="sekolah">SMK PGRI 2 PONOROGO</div>
                <div class="kompetensi">TERAKREDITASI "A" &bull; KELOMPOK TEKNOLOGI DAN REKAYASA</div>
                <div class="alamat">Jl. Soekarno-Hatta, Ponorogo, Jawa Timur 63419 &bull; Telp. (0352) 481234 &bull; Website: smkpgri2ponorogo.sch.id</div>
            </div>
        </header>

        <div class="judul-surat-wrap">
            <h1 class="judul-surat"><?= htmlspecialchars($namaSurat) ?></h1>
            <p class="nomor-surat">Nomor: <?= htmlspecialchars($nomorSurat) ?></p>
        </div>

        <div class="isi-surat">
            <p><?= $paragrafPembuka ?></p>

            <table class="tabel-biodata">
                <tr>
                    <td class="label-col">Nama Lengkap</td>
                    <td class="sep-col">:</td>
                    <td><strong><?= htmlspecialchars($namaSiswa) ?></strong></td>
                </tr>
                <tr>
                    <td class="label-col">NIS / NISN</td>
                    <td class="sep-col">:</td>
                    <td><?= htmlspecialchars($nisTampil) ?></td>
                </tr>
                <tr>
                    <td class="label-col">Tempat, Tanggal Lahir</td>
                    <td class="sep-col">:</td>
                    <td><?= htmlspecialchars($ttlTampil) ?></td>
                </tr>
                <tr>
                    <td class="label-col">Kelas / Kompetensi Keahlian</td>
                    <td class="sep-col">:</td>
                    <td><?= htmlspecialchars($kelas . ' - ' . $jurusan) ?></td>
                </tr>
                <tr>
                    <td class="label-col">Alamat</td>
                    <td class="sep-col">:</td>
                    <td><?= htmlspecialchars($alamat) ?></td>
                </tr>
            </table>

            <p><?= $paragrafPenutup ?></p>

            <p>Demikian surat ini dibuat dengan sebenar-benarnya agar dapat dipergunakan sebagaimana mestinya.</p>
        </div>

        <div class="ttd-section">
            <div class="ttd-box">
                <div>Ponorogo, <?= htmlspecialchars($tglTerbit) ?></div>
                <div>Kepala SMK PGRI 2 Ponorogo,</div>
                <div class="ttd-space">
                    <span class="ttd-stamp">DISAHKAN SECARA ELEKTRONIK</span>
                </div>
                <div class="ttd-nama">Syamhudi Arifin, S.E., M.M.</div>
                <div>NPA. PGRI 13120900123</div>
            </div>
        </div>
    </div>

    <?php if ($autoPrint): ?>
    <script>
        window.addEventListener('load', function () {
            window.print();
        });
    </script>
    <?php endif; ?>
</body>
</html>