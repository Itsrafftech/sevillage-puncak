<?php
require_once __DIR__ . '/../config/fungsi.php';
wajib_peran('Finance');

$id = $_GET['id'] ?? ($_POST['id'] ?? '');
$s = $db->prepare("SELECT r.*, p.nama AS nama_pelanggan, l.nama_layanan FROM reservasi_penginapan r
    JOIN pelanggan p ON p.id_pelanggan = r.id_pelanggan JOIN layanan l ON l.id_layanan = r.id_layanan
    WHERE r.id_reservasi = ?");
$s->execute([$id]);
$r = $s->fetch();
if (!$r) { simpan_pesan('Reservasi tidak ditemukan.', 'error'); alihkan('/reservasi/index.php'); }
if ($r['status_reservasi'] !== 'Dipesan') { simpan_pesan('Hanya reservasi berstatus Dipesan yang bisa dibayar.', 'error'); alihkan('/reservasi/index.php'); }

$malam = [];
$rincian = [];
$total = 0;
$tarif_ada = true;
for ($t = strtotime($r['tgl_check_in']); $t < strtotime($r['tgl_check_out']); $t = strtotime('+1 day', $t)) {
    $tgl = date('Y-m-d', $t);
    $harga = cari_harga($r['id_layanan'], $tgl);
    if ($harga === null) { $tarif_ada = false; break; }
    $malam[$harga] = ($malam[$harga] ?? 0) + 1;
    $rincian[] = [$tgl, jenis_hari($tgl), $harga];
    $total += $harga;
}

$galat = [];
if (!$tarif_ada) $galat[] = 'Tarif penginapan untuk tanggal ' . tanggal($tgl) . ' belum tersedia, pembayaran belum bisa diproses.';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tarif_ada) {
    csrf_cek();
    $metode = $_POST['metode_bayar'] ?? '';
    if (!in_array($metode, ['Tunai', 'Transfer', 'Debit'], true)) {
        $galat[] = 'Pilih metode bayar.';
    } else {
        try {
            $db->beginTransaction();
            $idt = id_baru('transaksi', 'id_transaksi', 'T', 3);
            $db->prepare('INSERT INTO transaksi (id_transaksi, id_pelanggan, id_karyawan, kanal_pemesanan, metode_bayar) VALUES (?, ?, ?, ?, ?)')
                ->execute([$idt, $r['id_pelanggan'], pengguna()['id'], $r['kanal_pemesanan'], $metode]);
            $no = 1;
            $ins = $db->prepare('INSERT INTO detail_transaksi (id_transaksi, no_urut, id_layanan, jumlah, harga_satuan) VALUES (?, ?, ?, ?, ?)');
            foreach ($malam as $harga => $jml) $ins->execute([$idt, $no++, $r['id_layanan'], $jml, $harga]);
            $db->prepare("UPDATE reservasi_penginapan SET id_transaksi = ?, status_reservasi = 'Dibayar' WHERE id_reservasi = ? AND status_reservasi = 'Dipesan'")
                ->execute([$idt, $id]);
            $db->commit();
            simpan_pesan("Reservasi $id lunas lewat transaksi $idt (" . rupiah($total) . ").");
            alihkan('/reservasi/index.php');
        } catch (PDOException $ex) {
            if ($db->inTransaction()) $db->rollBack();
            $galat[] = pesan_db($ex);
        }
    }
}

$judul = 'Bayar Reservasi';
$aktif = 'reservasi';
require __DIR__ . '/../layout/header.php';
?>
<p class="jejak"><a href="/reservasi/index.php">Reservasi</a> / Bayar</p>
<div class="kepala"><h1>Bayar Reservasi <?= e($id) ?></h1></div>
<div class="lebar-form">
    <?php foreach ($galat as $g): ?><div class="pesan pesan-error"><?= e($g) ?></div><?php endforeach; ?>
    <div class="kartu">
        <div class="kartu-judul">
            <h2><?= e($r['nama_pelanggan']) ?> - <?= e($r['nama_layanan'] . ' #' . $r['no_unit']) ?></h2>
            <p class="redup kecil"><?= e(tanggal($r['tgl_check_in'])) ?> s/d <?= e(tanggal($r['tgl_check_out'])) ?> - kanal <?= e($r['kanal_pemesanan']) ?></p>
        </div>
        <?php if ($tarif_ada): ?>
        <div class="tabel-geser">
        <table class="tabel">
            <thead><tr><th>Malam</th><th>Jenis hari</th><th class="kanan">Tarif</th></tr></thead>
            <tbody>
            <?php foreach ($rincian as $x): ?>
                <tr><td><?= e(tanggal($x[0])) ?></td><td><?= e($x[1]) ?></td><td class="kanan"><?= e(rupiah($x[2])) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot><tr><th colspan="2">Total</th><th class="kanan"><?= e(rupiah($total)) ?></th></tr></tfoot>
        </table>
        </div>
        <?php endif; ?>
    </div>
    <?php if ($tarif_ada): ?>
    <form class="kartu kartu-isi" method="post">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($id) ?>">
        <label>Metode bayar <span class="wajib">*</span>
            <select name="metode_bayar"><?php foreach (['Tunai', 'Transfer', 'Debit'] as $m): ?><option><?= e($m) ?></option><?php endforeach; ?></select>
        </label>
        <div class="aksi-form">
            <button class="tombol tombol-utama" type="submit">Bayar sekarang</button>
            <a class="tombol tombol-garis" href="/reservasi/index.php">Batal</a>
        </div>
    </form>
    <?php else: ?><a class="tombol tombol-garis" href="/reservasi/index.php">Kembali</a><?php endif; ?>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
