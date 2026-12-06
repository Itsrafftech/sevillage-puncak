<?php
// Header + navbar. Variabel yang dipakai: $judul (judul halaman), $aktif (nama menu aktif).
$u = user();
$aktif = $aktif ?? '';
$menu_semua = [
    'pelanggan' => ['Pelanggan', '/pelanggan/index.php'],
    'reservasi' => ['Reservasi', '/reservasi/index.php'],
    'transaksi' => ['Transaksi', '/transaksi/index.php'],
    'tarif'     => ['Tarif', '/tarif/index.php'],
    'laporan'   => ['Laporan', '/laporan/index.php'],
];
$pesan = ambil_flash();
csrf_token(); // pastikan cookie CSRF sudah ada sebelum form tampil
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul ?? 'Sevillage Puncak') ?> - Sevillage Puncak</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<nav class="navbar">
    <a class="brand" href="/index.php">Sevillage Puncak</a>
    <?php if ($u): ?>
    <div class="menu">
        <a href="/index.php" class="<?= $aktif === 'dashboard' ? 'aktif' : '' ?>">Dashboard</a>
        <?php foreach ($menu_semua as $kode => $m): if (!boleh_menu($kode)) continue; ?>
            <a href="<?= $m[1] ?>" class="<?= $aktif === $kode ? 'aktif' : '' ?>"><?= $m[0] ?></a>
        <?php endforeach; ?>
    </div>
    <div class="akun"><?= e($u['nama']) ?> (<?= e($u['peran']) ?>) · <a href="/logout.php">Keluar</a></div>
    <?php endif; ?>
</nav>
<main class="isi">
<?php if ($pesan): ?>
    <div class="pesan <?= $pesan['jenis'] === 'error' ? 'pesan-error' : 'pesan-ok' ?>"><?= e($pesan['pesan']) ?></div>
<?php endif; ?>
