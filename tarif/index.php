<?php
require_once __DIR__ . '/../config/fungsi.php';
wajib_akses('tarif');

$id_layanan = $_GET['layanan'] ?? '';
$semua = $db->query('SELECT id_layanan, nama_layanan FROM layanan ORDER BY id_layanan')->fetchAll();

$s = $db->prepare("SELECT t.*, l.nama_layanan, l.jenis_layanan FROM tarif t JOIN layanan l ON l.id_layanan = t.id_layanan
    WHERE (:l = '' OR t.id_layanan = :l)
    ORDER BY t.id_layanan, t.jenis_hari, t.berlaku_mulai");
$s->execute([':l' => $id_layanan]);
$daftar = $s->fetchAll();
$hari_ini = date('Y-m-d');

$judul = 'Tarif';
$aktif = 'tarif';
require __DIR__ . '/../layout/header.php';
?>
<div class="kepala">
    <div>
        <h1>Riwayat Tarif</h1>
        <p class="redup">Setiap perubahan harga tercatat sebagai periode baru, sehingga tarif lama tetap bisa ditelusuri.</p>
    </div>
</div>
<form class="filter" method="get">
    <label>Layanan
        <select name="layanan">
            <option value="">Semua layanan</option>
            <?php foreach ($semua as $l): ?>
                <option value="<?= e($l['id_layanan']) ?>" <?= $l['id_layanan'] === $id_layanan ? 'selected' : '' ?>><?= e($l['id_layanan'] . ' - ' . $l['nama_layanan']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button class="tombol tombol-garis" type="submit">Tampilkan</button>
</form>
<div class="kartu tabel-geser">
<table class="tabel">
    <thead><tr><th>Layanan</th><th>Jenis hari</th><th class="kanan">Harga</th><th>Berlaku mulai</th><th>Berlaku sampai</th><th>Keterangan</th></tr></thead>
    <tbody>
    <?php foreach ($daftar as $t):
        $berlaku = $t['berlaku_mulai'] <= $hari_ini && ($t['berlaku_sampai'] === null || $t['berlaku_sampai'] >= $hari_ini);
    ?>
    <tr>
        <td><?= e($t['nama_layanan']) ?></td>
        <td><?= e($t['jenis_hari']) ?></td>
        <td class="kanan"><?= e(rupiah($t['harga'])) ?></td>
        <td><?= e(tanggal($t['berlaku_mulai'])) ?></td>
        <td><?= $t['berlaku_sampai'] ? e(tanggal($t['berlaku_sampai'])) : 'sekarang' ?></td>
        <td><?= $berlaku ? label_status('Aktif') : '<span class="redup kecil">riwayat</span>' ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$daftar): ?><tr><td colspan="6" class="redup">Tidak ada data.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
<p class="jumlah">Menampilkan <?= count($daftar) ?> tarif</p>
<?php require __DIR__ . '/../layout/footer.php'; ?>
