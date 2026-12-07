<?php
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/_baca.php';
wajib_tulis('pelanggan');

$galat = [];
$v = ['nama' => '', 'no_telepon' => '', 'is_ots' => isset($_GET['ots']), 'is_tamu_penginapan' => isset($_GET['tamu']),
        'is_grup' => false, 'nama_rombongan' => '', 'alamat' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    [$v, $galat] = baca_pelanggan();
    if (!$galat) {
        try {
            $id = id_baru('pelanggan', 'id_pelanggan', 'P', 3);
            $s = $db->prepare('INSERT INTO pelanggan (id_pelanggan, nama, no_telepon, is_grup, is_tamu_penginapan, is_ots, nama_rombongan, alamat)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $b = fn($x) => $x ? 't' : 'f';
            $s->execute([$id, $v['nama'], $v['no_telepon'], $b($v['is_grup']), $b($v['is_tamu_penginapan']), $b($v['is_ots']), $v['nama_rombongan'], $v['alamat']]);
            simpan_pesan("Pelanggan $id berhasil ditambahkan.");
            $tujuan = ['transaksi' => '/transaksi/tambah.php', 'reservasi' => '/reservasi/tambah.php'][$_GET['kembali'] ?? ''] ?? '';
            alihkan($tujuan ? $tujuan . '?pelanggan=' . urlencode($id) : '/pelanggan/index.php');
        } catch (PDOException $ex) {
            $galat[] = pesan_db($ex);
        }
    }
}

$judul = 'Tambah Pelanggan';
$aktif = 'pelanggan';
require __DIR__ . '/../layout/header.php';
?>
<p class="jejak"><a href="/pelanggan/index.php">Pelanggan</a> / Tambah</p>
<div class="kepala"><h1>Tambah Pelanggan</h1></div>
<div class="kartu kartu-isi lebar-form">
    <?php foreach ($galat as $g): ?><div class="pesan pesan-error"><?= e($g) ?></div><?php endforeach; ?>
    <?php require __DIR__ . '/_form.php'; ?>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
