<?php
// Tambah reservasi. Status otomatis "Dipesan", petugas = karyawan yang login.
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/_cek.php';
wajib_tulis('reservasi');

$galat = [];
$v = ['id_pelanggan' => '', 'id_layanan' => '', 'no_unit' => '', 'tgl_check_in' => '', 'tgl_check_out' => '',
      'jumlah_tamu' => '', 'jenis_kendaraan' => '', 'kanal_pemesanan' => 'Loket'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $v = baca_reservasi();
    $galat = validasi_reservasi($v);
    if (!$galat) {
        try {
            $id = id_baru('reservasi_penginapan', 'id_reservasi', 'R', 3);
            $s = $db->prepare("INSERT INTO reservasi_penginapan (id_reservasi, id_pelanggan, id_layanan, no_unit, id_karyawan,
                tgl_check_in, tgl_check_out, jumlah_tamu, jenis_kendaraan, kanal_pemesanan, status_reservasi)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Dipesan')");
            $s->execute([$id, $v['id_pelanggan'], $v['id_layanan'], $v['no_unit'], user()['id'],
                $v['tgl_check_in'], $v['tgl_check_out'], $v['jumlah_tamu'], $v['jenis_kendaraan'], $v['kanal_pemesanan']]);
            flash("Reservasi $id berhasil dibuat dengan status Dipesan.");
            redirect('/reservasi/index.php');
        } catch (PDOException $ex) {
            $galat[] = pesan_db($ex);
        }
    }
}

$judul = 'Tambah Reservasi';
$aktif = 'reservasi';
require __DIR__ . '/../layout/header.php';
?>
<h1>Tambah Reservasi</h1>
<div class="kotak">
    <?php foreach ($galat as $g): ?><div class="pesan pesan-error"><?= e($g) ?></div><?php endforeach; ?>
    <?php form_reservasi($v); ?>
        <button type="submit">Simpan</button>
        <a class="tombol biasa" href="/reservasi/index.php">Batal</a>
    </form>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
