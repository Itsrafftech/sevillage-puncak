<?php
require_once __DIR__ . '/koneksi.php';

ob_start();
date_default_timezone_set('Asia/Jakarta');

foreach ($_GET as $k => $v) {
    if (is_array($v)) unset($_GET[$k]);
}
foreach ($_POST as $k => $v) {
    if (!is_array($v)) continue;
    if (in_array($k, ['layanan', 'jumlah'], true)) $_POST[$k] = array_filter($v, 'is_scalar');
    else unset($_POST[$k]);
}

const HASH_DEMO = '$2y$10$.LBR5.6sOkCIxPgXS.LOqexaWhpiVVBeMbHCFi1A8yDu.uvDY7MEi';
$akun_demo = [
    'K-008' => ['peran' => 'Front Office', 'menu' => ['pelanggan', 'reservasi']],
    'K-007' => ['peran' => 'Ticketing',    'menu' => ['pelanggan', 'transaksi']],
    'K-009' => ['peran' => 'Finance',      'menu' => ['reservasi', 'transaksi', 'tarif', 'laporan']],
    'K-002' => ['peran' => 'Manajer',      'menu' => ['pelanggan', 'reservasi', 'transaksi', 'tarif', 'laporan']],
];
$akses_tulis = [
    'pelanggan' => ['Front Office', 'Ticketing'],
    'reservasi' => ['Front Office'],
    'transaksi' => ['Ticketing'],
];

function e($teks) { return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8'); }
function rupiah($angka) { return 'Rp ' . number_format((float)$angka, 0, ',', '.'); }
function tanggal($tgl) {
    if (!$tgl) return '-';
    $bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $t = strtotime($tgl);
    return date('j', $t) . ' ' . $bulan[date('n', $t) - 1] . ' ' . date('Y', $t);
}

function kunci() { return getenv('APP_KEY') ?: 'kunci-lokal-ganti-di-produksi'; }
function cookie_aman() {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}
function set_cookie_ttd($nama, $isi, $detik) {
    $payload = base64_encode($isi);
    $ttd = hash_hmac('sha256', $payload, kunci());
    setcookie($nama, $payload . '.' . $ttd, [
        'expires' => $detik ? time() + $detik : 1, 'path' => '/',
        'httponly' => true, 'samesite' => 'Lax', 'secure' => cookie_aman(),
    ]);
    $_COOKIE[$nama] = $payload . '.' . $ttd;
}
function baca_cookie_ttd($nama) {
    $c = $_COOKIE[$nama] ?? '';
    if (!str_contains($c, '.')) return null;
    [$payload, $ttd] = explode('.', $c, 2);
    if (!hash_equals(hash_hmac('sha256', $payload, kunci()), $ttd)) return null;
    $isi = base64_decode($payload, true);
    return $isi === false ? null : $isi;
}

function masuk($id, $password) {
    global $akun_demo;
    if (!isset($akun_demo[$id]) || !password_verify($password, HASH_DEMO)) return false;
    set_cookie_ttd('sesi', $id, 8 * 3600);
    return true;
}
function keluar() { set_cookie_ttd('sesi', '', 0); unset($_COOKIE['sesi']); }

function pengguna() {
    global $akun_demo, $db;
    static $pengguna = false;
    if ($pengguna !== false) return $pengguna;
    $id = baca_cookie_ttd('sesi');
    if (!$id || !isset($akun_demo[$id])) return $pengguna = null;
    $s = $db->prepare('SELECT nama FROM karyawan WHERE id_karyawan = ?');
    $s->execute([$id]);
    $nama = $s->fetchColumn();
    if ($nama === false) return $pengguna = null;
    return $pengguna = ['id' => $id, 'nama' => $nama] + $akun_demo[$id];
}

function wajib_login() {
    if (!pengguna()) { header('Location: /login.php'); exit; }
}
function boleh_menu($modul) { return in_array($modul, pengguna()['menu'] ?? [], true); }
function boleh_tulis($modul) { global $akses_tulis; return in_array(pengguna()['peran'] ?? '', $akses_tulis[$modul] ?? [], true); }

function wajib_akses($modul) {
    wajib_login();
    if (!boleh_menu($modul)) { simpan_pesan('Anda tidak punya akses ke halaman itu.', 'error'); alihkan('/index.php'); }
}
function wajib_tulis($modul) {
    wajib_akses($modul);
    if (!boleh_tulis($modul)) { simpan_pesan('Peran Anda hanya boleh melihat data.', 'error'); alihkan('/index.php'); }
}
function wajib_peran($peran) {
    wajib_login();
    if (pengguna()['peran'] !== $peran) { simpan_pesan('Aksi ini khusus peran ' . $peran . '.', 'error'); alihkan('/index.php'); }
}
function alihkan($url) { header('Location: ' . $url); exit; }

function csrf_token() {
    $t = baca_cookie_ttd('csrf');
    if (!$t) { $t = bin2hex(random_bytes(16)); set_cookie_ttd('csrf', $t, 8 * 3600); }
    return $t;
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_cek() {
    $t = baca_cookie_ttd('csrf');
    if (!$t || !hash_equals($t, $_POST['csrf'] ?? '')) {
        simpan_pesan('Sesi form tidak valid, silakan coba lagi.', 'error');
        alihkan('/index.php');
    }
}

function simpan_pesan($pesan, $jenis = 'ok') {
    set_cookie_ttd('flash', $jenis . '|' . $pesan, 60);
}
function ambil_pesan() {
    $f = baca_cookie_ttd('flash');
    if ($f === null) return null;
    set_cookie_ttd('flash', '', 0); unset($_COOKIE['flash']);
    [$jenis, $pesan] = explode('|', $f, 2) + [1 => ''];
    return ['jenis' => $jenis, 'pesan' => $pesan];
}

function id_baru($tabel, $kolom, $prefix, $lebar) {
    global $db;
    $s = $db->prepare("SELECT COALESCE(MAX(CAST(SUBSTRING($kolom FROM '[0-9]+$') AS INTEGER)), 0) FROM $tabel WHERE $kolom LIKE ?");
    $s->execute([$prefix . '-%']);
    return $prefix . '-' . str_pad((string)($s->fetchColumn() + 1), $lebar, '0', STR_PAD_LEFT);
}

function jenis_hari($tgl) {
    return in_array(date('N', strtotime($tgl)), [6, 7]) ? 'Weekend' : 'Weekday';
}
function cari_harga($id_layanan, $tgl) {
    global $db;
    $s = $db->prepare('SELECT harga FROM tarif WHERE id_layanan = ? AND jenis_hari = ?
        AND berlaku_mulai <= ? AND (berlaku_sampai IS NULL OR berlaku_sampai >= ?)');
    $s->execute([$id_layanan, jenis_hari($tgl), $tgl, $tgl]);
    $h = $s->fetchColumn();
    return $h === false ? null : (int)$h;
}

function pesan_db(PDOException $ex) {
    $m = $ex->errorInfo[2] ?? $ex->getMessage();
    if (preg_match('/ERROR:\s*(.+?)(\n|CONTEXT|$)/s', $m, $x)) $m = trim($x[1]);
    return 'Database menolak data: ' . $m;
}

function tanggal_valid($t) {
    $d = DateTime::createFromFormat('Y-m-d', (string)$t);
    return $d && $d->format('Y-m-d') === $t;
}

function label_status($status) {
    $kelas = strtolower(str_replace(' ', '-', $status));
    return '<span class="badge b-' . e($kelas) . '">' . e($status) . '</span>';
}

function nomor_hp($cari) {
    if (!preg_match('/^[\d\s+\-().]+$/', $cari)) return '';
    $angka = preg_replace('/\D/', '', $cari);
    if (strpos($angka, '62') === 0) $angka = '0' . substr($angka, 2);
    return strlen($angka) >= 4 ? $angka : '';
}

function param_cari($cari) {
    $hp = nomor_hp($cari);
    return [':c' => $cari, ':p' => '%' . $cari . '%', ':h' => $hp === '' ? '' : '%' . $hp . '%'];
}

function sorot($teks, $kunci) {
    $teks = (string)$teks;
    if ($kunci === '' || $teks === '') return e($teks);
    $bagian = preg_split('/(' . preg_quote($kunci, '/') . ')/iu', $teks, -1, PREG_SPLIT_DELIM_CAPTURE);
    $hasil = '';
    foreach ($bagian as $i => $b) $hasil .= $i % 2 ? '<mark>' . e($b) . '</mark>' : e($b);
    return $hasil;
}

function sorot_hp($telepon, $cari) {
    $hp = nomor_hp($cari);
    return sorot($telepon ?? '-', $hp !== '' ? $hp : $cari);
}
