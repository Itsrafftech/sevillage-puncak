<?php
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/_cek.php';
wajib_tulis('reservasi');

$galat = [];
$v = ['id_pelanggan' => $_GET['pelanggan'] ?? '', 'id_layanan' => '', 'no_unit' => '', 'tgl_check_in' => '', 'tgl_check_out' => '',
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
            $s->execute([$id, $v['id_pelanggan'], $v['id_layanan'], $v['no_unit'], pengguna()['id'],
                $v['tgl_check_in'], $v['tgl_check_out'], $v['jumlah_tamu'], $v['jenis_kendaraan'], $v['kanal_pemesanan']]);
            simpan_pesan("Reservasi $id berhasil dibuat dengan status Dipesan.");
            alihkan('/reservasi/index.php');
        } catch (PDOException $ex) {
            $galat[] = pesan_db($ex);
        }
    }
}

$judul = 'Tambah Reservasi';
$aktif = 'reservasi';
require __DIR__ . '/../layout/header.php';
?>
<p class="jejak"><a href="/reservasi/index.php">Reservasi</a> / Tambah</p>
<div class="kepala"><h1>Tambah Reservasi</h1></div>
<div class="form-samping">
    <div class="kartu kartu-isi">
        <?php foreach ($galat as $g): ?><div class="pesan pesan-error"><?= e($g) ?></div><?php endforeach; ?>
        <?php form_reservasi($v); ?>
            <div class="aksi-form">
                <button class="tombol tombol-utama" type="submit">Simpan</button>
                <a class="tombol tombol-garis" href="/reservasi/index.php">Batal</a>
            </div>
        </form>
    </div>
    <?php kartu_aturan(); ?>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
