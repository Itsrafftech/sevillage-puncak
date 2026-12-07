<?php
function ikon($nama) {
    $garis = [
        'gunung' => '<path d="M3 19l6-11 4 7 2.5-4L21 19z"/>',
        'dashboard' => '<path d="M3 11l9-7 9 7"/><path d="M5.5 10v10h13V10"/><path d="M10 20v-6h4v6"/>',
        'pelanggan' => '<circle cx="12" cy="8" r="4"/><path d="M4 20c1.5-4 4.5-5.5 8-5.5s6.5 1.5 8 5.5"/>',
        'reservasi' => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M8 3v4M16 3v4"/>',
        'transaksi' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/>',
        'tarif' => '<path d="M3 12V4h8l10 10-7 7z"/><circle cx="7.5" cy="8.5" r="1.5"/>',
        'laporan' => '<path d="M4 20h16M7 20v-7M12 20V5M17 20v-10"/>',
        'keluar' => '<path d="M10 4H5v16h5"/><path d="M14 8l4 4-4 4M18 12H9"/>',
        'cari' => '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l4 4"/>',
    ];
    return '<svg class="ikon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $garis[$nama] . '</svg>';
}

$u = pengguna();
$aktif = $aktif ?? '';
$menu_semua = [
    'dashboard' => ['Dashboard', '/index.php'],
    'pelanggan' => ['Pelanggan', '/pelanggan/index.php'],
    'reservasi' => ['Reservasi', '/reservasi/index.php'],
    'transaksi' => ['Transaksi', '/transaksi/index.php'],
    'tarif'     => ['Tarif', '/tarif/index.php'],
    'laporan'   => ['Laporan', '/laporan/index.php'],
];
$pesan = ambil_pesan();
csrf_token();
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul ?? 'Sevillage Puncak') ?> - Sevillage Puncak</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<?php if ($u): ?>
<div class="kerangka">
<aside class="samping">
    <div class="samping-atas">
        <a class="merek" href="/index.php"><?= ikon('gunung') ?> Sevillage Puncak</a>
        <button type="button" class="tombol-menu" aria-expanded="false" aria-controls="samping-isi">Menu</button>
    </div>
    <div class="samping-isi" id="samping-isi">
        <div class="info-pengguna">
            <span><?= e($u['peran']) ?></span>
            <strong><?= e($u['nama']) ?></strong>
            <span><?= e($u['id']) ?></span>
        </div>
        <p class="judul-menu">MENU UTAMA</p>
        <nav class="menu">
            <?php foreach ($menu_semua as $kode => $m): if ($kode !== 'dashboard' && !boleh_menu($kode)) continue; ?>
                <a href="<?= $m[1] ?>" class="nav<?= $aktif === $kode ? ' aktif' : '' ?>"><?= ikon($kode) ?><span><?= $m[0] ?></span></a>
            <?php endforeach; ?>
        </nav>
        <a class="nav nav-keluar" href="/logout.php"><?= ikon('keluar') ?><span>Keluar</span></a>
    </div>
</aside>
<main class="konten">
<?php else: ?>
<main class="halaman-masuk">
<?php endif; ?>
<?php if ($pesan): ?>
    <div class="pesan <?= $pesan['jenis'] === 'error' ? 'pesan-error' : 'pesan-ok' ?>"><?= e($pesan['pesan']) ?></div>
<?php endif; ?>
