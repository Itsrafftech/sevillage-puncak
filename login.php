<?php
require_once __DIR__ . '/config/fungsi.php';

if (pengguna()) alihkan('/index.php');

$galat = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $t = baca_cookie_ttd('csrf');
    if (!$t || !hash_equals($t, $_POST['csrf'] ?? '')) {
        $galat = 'Sesi form tidak valid, silakan coba lagi.';
    } elseif (masuk($_POST['id'] ?? '', $_POST['password'] ?? '')) {
        alihkan('/index.php');
    } else {
        $galat = 'Akun atau password salah.';
    }
}

$nama = [];
foreach ($db->query('SELECT id_karyawan, nama FROM karyawan') as $k) $nama[$k['id_karyawan']] = $k['nama'];

$judul = 'Masuk';
$aktif = '';
require __DIR__ . '/layout/header.php';
?>
<div class="masuk-foto">
    <img src="/assets/img/sevillage-lanskap.jpg" alt="Pemandangan Sevillage Puncak dari atas dengan tenda segitiga dan kabut" width="1400" height="1050">
    <div class="keterangan-foto">
        <strong>Taman Wisata Alam Sevillage</strong>
        <span>Glamping, tiket wisata, dan paket rombongan di Puncak, Bogor.</span>
    </div>
</div>
<div class="masuk-form">
    <div class="masuk-isi">
        <div class="kotak-logo">
            <img src="/assets/img/sevillage-logo.jpg" alt="Logo Sevillage Glamping and Leasure" width="220" height="220" loading="lazy">
        </div>
        <h1>Masuk petugas</h1>
        <p class="redup">Sistem reservasi dan tiket Sevillage Puncak</p>
        <form method="post">
            <?= csrf_field() ?>
            <?php if ($galat): ?><div class="pesan pesan-error"><?= e($galat) ?></div><?php endif; ?>
            <label>Kode karyawan
                <select name="id">
                    <?php foreach ($akun_demo as $id => $a): ?>
                        <option value="<?= e($id) ?>"><?= e($id . ' - ' . ($nama[$id] ?? $a['peran'])) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Password
                <input type="password" name="password" required>
            </label>
            <button class="tombol tombol-utama tombol-lebar" type="submit">Masuk</button>
        </form>
        <div class="kartu akun-demo">
            <strong>Akun demo</strong>
            <ul>
                <?php foreach ($akun_demo as $id => $a): ?>
                    <li><?= e($id . ' ' . $a['peran']) ?></li>
                <?php endforeach; ?>
            </ul>
            <p>Password: <strong>demo1234</strong></p>
        </div>
    </div>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
