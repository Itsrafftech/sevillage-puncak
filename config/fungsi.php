<?php
// Fungsi-fungsi kecil yang dipakai di semua halaman.

require_once __DIR__ . '/koneksi.php';

// Buffer output supaya cookie/redirect tetap bisa dikirim di tengah halaman
ob_start();
date_default_timezone_set('Asia/Jakarta');

// ---------- Akun demo (password: demo1234) ----------
// Nama diambil dari tabel karyawan. Hash dibuat dengan password_hash().
const HASH_DEMO = '$2y$10$.LBR5.6sOkCIxPgXS.LOqexaWhpiVVBeMbHCFi1A8yDu.uvDY7MEi';
$AKUN = [
    'K-008' => ['peran' => 'Front Office', 'menu' => ['pelanggan', 'reservasi']],
    'K-007' => ['peran' => 'Ticketing',    'menu' => ['pelanggan', 'transaksi']],
    'K-009' => ['peran' => 'Finance',      'menu' => ['reservasi', 'transaksi', 'tarif', 'laporan']],
    'K-002' => ['peran' => 'Manajer',      'menu' => ['pelanggan', 'reservasi', 'transaksi', 'tarif', 'laporan']],
];
// Peran yang boleh mengubah data per modul
$TULIS = [
    'pelanggan' => ['Front Office', 'Ticketing'],
    'reservasi' => ['Front Office'],     // bayar.php khusus Finance (dicek di halamannya)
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

// ---------- Cookie bertanda tangan (pengganti session) ----------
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

// ---------- Login ----------
function login($id, $password) {
    global $AKUN;
    if (!isset($AKUN[$id]) || !password_verify($password, HASH_DEMO)) return false;
    set_cookie_ttd('sesi', $id, 8 * 3600);
    return true;
}
function logout() { set_cookie_ttd('sesi', '', 0); unset($_COOKIE['sesi']); }

// Data user yang sedang login (null jika belum)
function user() {
    global $AKUN, $db;
    static $user = false;
    if ($user !== false) return $user;
    $id = baca_cookie_ttd('sesi');
    if (!$id || !isset($AKUN[$id])) return $user = null;
    $s = $db->prepare('SELECT nama FROM karyawan WHERE id_karyawan = ?');
    $s->execute([$id]);
    $nama = $s->fetchColumn();
    if ($nama === false) return $user = null;
    return $user = ['id' => $id, 'nama' => $nama] + $AKUN[$id];
}

// Wajib login + wajib punya akses ke modul; kalau tidak, kembali ke dashboard
function wajib_login() {
    if (!user()) { header('Location: /login.php'); exit; }
}
function boleh_menu($modul) { return in_array($modul, user()['menu'] ?? [], true); }
function boleh_tulis($modul) { global $TULIS; return in_array(user()['peran'] ?? '', $TULIS[$modul] ?? [], true); }

function wajib_akses($modul) {
    wajib_login();
    if (!boleh_menu($modul)) { flash('Anda tidak punya akses ke halaman itu.', 'error'); redirect('/index.php'); }
}
function wajib_tulis($modul) {
    wajib_akses($modul);
    if (!boleh_tulis($modul)) { flash('Peran Anda hanya boleh melihat data.', 'error'); redirect('/index.php'); }
}
function wajib_peran($peran) {
    wajib_login();
    if (user()['peran'] !== $peran) { flash('Aksi ini khusus peran ' . $peran . '.', 'error'); redirect('/index.php'); }
}
function redirect($url) { header('Location: ' . $url); exit; }

// ---------- CSRF (token ikut cookie, tanpa session) ----------
function csrf_token() {
    $t = baca_cookie_ttd('csrf');
    if (!$t) { $t = bin2hex(random_bytes(16)); set_cookie_ttd('csrf', $t, 8 * 3600); }
    return $t;
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_cek() {
    $t = baca_cookie_ttd('csrf');
    if (!$t || !hash_equals($t, $_POST['csrf'] ?? '')) {
        flash('Sesi form tidak valid, silakan coba lagi.', 'error');
        redirect('/index.php');
    }
}

// ---------- Pesan flash lewat cookie singkat ----------
function flash($pesan, $jenis = 'ok') {
    set_cookie_ttd('flash', $jenis . '|' . $pesan, 60);
}
function ambil_flash() {
    $f = baca_cookie_ttd('flash');
    if ($f === null) return null;
    set_cookie_ttd('flash', '', 0); unset($_COOKIE['flash']);
    [$jenis, $pesan] = explode('|', $f, 2) + [1 => ''];
    return ['jenis' => $jenis, 'pesan' => $pesan];
}

// ---------- ID baru mengikuti format data (P-001, T-001, R-001, TK-0001) ----------
function id_baru($tabel, $kolom, $prefix, $lebar) {
    global $db;
    // $tabel dan $kolom hanya dari kode kita sendiri, bukan input pengguna
    $s = $db->prepare("SELECT COALESCE(MAX(CAST(SUBSTRING($kolom FROM '[0-9]+$') AS INTEGER)), 0) FROM $tabel WHERE $kolom LIKE ?");
    $s->execute([$prefix . '-%']);
    return $prefix . '-' . str_pad((string)($s->fetchColumn() + 1), $lebar, '0', STR_PAD_LEFT);
}

// ---------- Aturan tarif ----------
function jenis_hari($tgl) {
    return in_array(date('N', strtotime($tgl)), [6, 7]) ? 'Weekend' : 'Weekday';
}
// Harga layanan pada tanggal tertentu; null jika tarif tidak ada
function cari_harga($id_layanan, $tgl) {
    global $db;
    $s = $db->prepare('SELECT harga FROM tarif WHERE id_layanan = ? AND jenis_hari = ?
        AND berlaku_mulai <= ? AND (berlaku_sampai IS NULL OR berlaku_sampai >= ?)');
    $s->execute([$id_layanan, jenis_hari($tgl), $tgl, $tgl]);
    $h = $s->fetchColumn();
    return $h === false ? null : (int)$h;
}

// Pesan ramah dari error database (trigger/constraint)
function pesan_db(PDOException $ex) {
    $m = $ex->errorInfo[2] ?? $ex->getMessage();
    if (preg_match('/ERROR:\s*(.+?)(\n|CONTEXT|$)/s', $m, $x)) $m = trim($x[1]);
    return 'Database menolak data: ' . $m;
}

function tanggal_valid($t) {
    $d = DateTime::createFromFormat('Y-m-d', (string)$t);
    return $d && $d->format('Y-m-d') === $t;
}

// Badge status berwarna pudar
function badge($status) {
    $kelas = strtolower(str_replace(' ', '-', $status));
    return '<span class="badge b-' . e($kelas) . '">' . e($status) . '</span>';
}
