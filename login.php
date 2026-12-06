<?php
// Halaman login: pilih akun demo, isi password.
require_once __DIR__ . '/config/fungsi.php';
global $AKUN;

if (user()) redirect('/index.php');

$galat = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Cek token CSRF (login tidak lewat csrf_cek() karena redirect-nya ke dashboard)
    $t = baca_cookie_ttd('csrf');
    if (!$t || !hash_equals($t, $_POST['csrf'] ?? '')) {
        $galat = 'Sesi form tidak valid, silakan coba lagi.';
    } elseif (login($_POST['id'] ?? '', $_POST['password'] ?? '')) {
        redirect('/index.php');
    } else {
        $galat = 'Akun atau password salah.';
    }
}

// Ambil nama karyawan untuk daftar akun
$nama = [];
foreach ($db->query('SELECT id_karyawan, nama FROM karyawan') as $k) $nama[$k['id_karyawan']] = $k['nama'];

$judul = 'Masuk';
$aktif = '';
require __DIR__ . '/layout/header.php';
?>
<div class="kotak kotak-kecil">
    <h1>Masuk</h1>
    <?php if ($galat): ?><div class="pesan pesan-error"><?= e($galat) ?></div><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <label>Akun
            <select name="id">
                <?php foreach ($AKUN as $id => $a): ?>
                    <option value="<?= e($id) ?>"><?= e(($nama[$id] ?? $id) . ' - ' . $a['peran']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Password
            <input type="password" name="password" required>
        </label>
        <button class="tombol" type="submit">Masuk</button>
    </form>
    <p class="kecil">Akun demo, password: <b>demo1234</b></p>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
