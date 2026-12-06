<?php
// Koneksi ke PostgreSQL memakai PDO.
// Di Vercel: env DB_URL (postgresql://user:pass@host/db?sslmode=require)
// Di Laragon: kalau DB_URL kosong, pakai localhost:5432 database "sevillage" user "postgres".

$db_url = getenv('DB_URL');

if ($db_url) {
    $u = parse_url($db_url);
    $host = $u['host'];
    $port = $u['port'] ?? 5432;
    $nama = ltrim($u['path'], '/');
    $user = urldecode($u['user'] ?? '');
    $pass = urldecode($u['pass'] ?? '');
    parse_str($u['query'] ?? '', $opsi);
    $ssl  = $opsi['sslmode'] ?? 'require';
    $dsn  = "pgsql:host=$host;port=$port;dbname=$nama;sslmode=$ssl";
} else {
    $dsn  = 'pgsql:host=localhost;port=5432;dbname=sevillage';
    $user = 'postgres';
    $pass = '';
}

try {
    $db = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $ex) {
    http_response_code(500);
    exit('Tidak bisa terhubung ke database. Periksa DB_URL.');
}
