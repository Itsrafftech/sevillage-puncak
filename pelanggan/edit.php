<?php
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/_baca.php';
wajib_tulis('pelanggan');

$id = $_GET['id'] ?? '';
$s = $db->prepare('SELECT * FROM pelanggan WHERE id_pelanggan = ?');
$s->execute([$id]);
$asli = $s->fetch();
if (!$asli) { simpan_pesan('Pelanggan tidak ditemukan.', 'error'); alihkan('/pelanggan/index.php'); }

$galat = [];
$v = $asli;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    [$v, $galat] = baca_pelanggan();
    if (!$galat) {
        try {
            $s = $db->prepare('UPDATE pelanggan SET nama = ?, no_telepon = ?, is_grup = ?, is_tamu_penginapan = ?, is_ots = ?,
                nama_rombongan = ?, alamat = ? WHERE id_pelanggan = ?');
            $b = fn($x) => $x ? 't' : 'f';
            $s->execute([$v['nama'], $v['no_telepon'], $b($v['is_grup']), $b($v['is_tamu_penginapan']), $b($v['is_ots']), $v['nama_rombongan'], $v['alamat'], $id]);
            simpan_pesan("Pelanggan $id berhasil diubah.");
            alihkan('/pelanggan/index.php');
        } catch (PDOException $ex) {
            $galat[] = pesan_db($ex);
        }
    }
}

$judul = 'Edit Pelanggan';
$aktif = 'pelanggan';
require __DIR__ . '/../layout/header.php';
?>
<p class="jejak"><a href="/pelanggan/index.php">Pelanggan</a> / Ubah</p>
<div class="kepala"><h1>Edit Pelanggan <?= e($id) ?></h1></div>
<div class="kartu kartu-isi lebar-form">
    <?php foreach ($galat as $g): ?><div class="pesan pesan-error"><?= e($g) ?></div><?php endforeach; ?>
    <?php require __DIR__ . '/_form.php'; ?>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
