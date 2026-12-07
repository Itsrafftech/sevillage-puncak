<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = '/' . trim(rawurldecode($path), '/');
if ($path === '/' || $path === '/api/index.php') $path = '/index.php';

$halaman = [
    '/index.php', '/login.php', '/logout.php',
    '/pelanggan/index.php', '/pelanggan/tambah.php', '/pelanggan/edit.php', '/pelanggan/hapus.php',
    '/reservasi/index.php', '/reservasi/tambah.php', '/reservasi/edit.php', '/reservasi/hapus.php', '/reservasi/bayar.php',
    '/transaksi/index.php', '/transaksi/tambah.php', '/transaksi/detail.php', '/transaksi/hapus.php',
    '/tarif/index.php', '/laporan/index.php',
];

if (str_starts_with($path, '/assets/')) {
    $file = realpath(__DIR__ . '/..' . $path);
    if ($file && str_starts_with($file, realpath(__DIR__ . '/../assets')) && is_file($file)) {
        $jenis_file = ['css' => 'text/css', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'svg' => 'image/svg+xml'];
        header('Content-Type: ' . ($jenis_file[strtolower(pathinfo($file, PATHINFO_EXTENSION))] ?? 'application/octet-stream'));
        readfile($file);
        exit;
    }
}

if (in_array($path, $halaman, true)) {
    chdir(dirname(__DIR__) . dirname($path));
    require dirname(__DIR__) . $path;
} else {
    http_response_code(404);
    echo '<!DOCTYPE html><meta charset="utf-8"><title>404</title><p>Halaman tidak ditemukan. <a href="/index.php">Ke dashboard</a>';
}
