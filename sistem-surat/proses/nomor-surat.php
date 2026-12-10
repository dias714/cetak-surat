<?php
if (basename($_SERVER['SCRIPT_FILENAME']) === basename(__FILE__)) {
    http_response_code(403);
    exit('Akses langsung tidak diizinkan.');
}

function bulan_romawi(int $bulan): string {
    $map = [
        1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV',
        5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII',
        9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
    ];
    return $map[$bulan] ?? 'I';
}

/**
 * Menghasilkan nomor surat resmi secara atomik di dalam transaksi PDO aktif.
 * Format: KODE_KLASIFIKASI/NOMOR_URUT/INSTANSI_KODE/BULAN_ROMAWI/TAHUN
 * Contoh: 421.3/001/SMK-PGRI2/XII/2026
 */
function generate_nomor_surat_resmi(PDO $pdo, int $pengajuanId): string {
    if (!$pdo->inTransaction()) {
        throw new RuntimeException('Pembuatan nomor surat wajib dijalankan di dalam transaksi database.');
    }

    // Pastikan pengajuan ini belum memiliki nomor surat
    $stmtCek = $pdo->prepare("SELECT nomor_lengkap FROM nomor_surat WHERE pengajuan_id = :pid LIMIT 1");
    $stmtCek->execute(['pid' => $pengajuanId]);
    $sudahAda = $stmtCek->fetchColumn();
    if ($sudahAda) {
        return $sudahAda;
    }

    // Ambil kode klasifikasi dari master jenis_surat
    $stmtKlas = $pdo->prepare("
        SELECT COALESCE(j.kode_klasifikasi, '421.3') AS kode_klasifikasi
        FROM pengajuan_surat p
        LEFT JOIN jenis_surat j ON j.id = p.jenis_surat_id
        WHERE p.id = :pid
        LIMIT 1
    ");
    $stmtKlas->execute(['pid' => $pengajuanId]);
    $kodeKlasifikasi = $stmtKlas->fetchColumn() ?: '421.3';

    $tahun = (int)date('Y');
    $bulanRomawi = bulan_romawi((int)date('n'));

    // Kunci baris terakhir pada tahun berjalan untuk mencegah duplikasi saat transaksi bersamaan
    $stmtLast = $pdo->prepare("
        SELECT nomor_urut
        FROM nomor_surat
        WHERE tahun = :tahun
        ORDER BY nomor_urut DESC
        LIMIT 1
        FOR UPDATE
    ");
    $stmtLast->execute(['tahun' => $tahun]);
    $lastUrut = $stmtLast->fetchColumn();

    $nextUrut   = $lastUrut ? ((int)$lastUrut + 1) : 1;
    $urutFormat = str_pad((string)$nextUrut, 3, '0', STR_PAD_LEFT);
    $nomorLengkap = "{$kodeKlasifikasi}/{$urutFormat}/" . INSTANSI_KODE . "/{$bulanRomawi}/{$tahun}";

    $stmtInsert = $pdo->prepare("
        INSERT INTO nomor_surat (tahun, nomor_urut, nomor_lengkap, pengajuan_id)
        VALUES (:tahun, :urut, :lengkap, :pid)
    ");
    $stmtInsert->execute([
        'tahun'   => $tahun,
        'urut'    => $nextUrut,
        'lengkap' => $nomorLengkap,
        'pid'     => $pengajuanId,
    ]);

    return $nomorLengkap;
}