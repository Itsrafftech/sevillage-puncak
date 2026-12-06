<?php
// Router sederhana untuk Vercel / php -S: cocokkan path dengan daftar halaman yang diizinkan.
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

// Saat dijalankan dengan `php -S localhost:8000 api/index.php`, file statis (css) dilayani di sini
if (str_starts_with($path, '/assets/')) {
    $file = realpath(__DIR__ . '/..' . $path);
    if ($file && str_starts_with($file, realpath(__DIR__ . '/../assets')) && is_file($file)) {
        header('Content-Type: ' . (str_ends_with($file, '.css') ? 'text/css' : 'application/octet-stream'));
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
