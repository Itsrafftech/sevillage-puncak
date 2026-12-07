<?php
require_once __DIR__ . '/../config/fungsi.php';
wajib_akses('transaksi');

$id = $_GET['id'] ?? '';
$s = $db->prepare("SELECT t.*, p.nama AS nama_pelanggan, k.nama AS nama_kasir, r.id_reservasi
    FROM transaksi t JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
    JOIN karyawan k ON k.id_karyawan = t.id_karyawan
    LEFT JOIN reservasi_penginapan r ON r.id_transaksi = t.id_transaksi
    WHERE t.id_transaksi = ?");
$s->execute([$id]);
$t = $s->fetch();
if (!$t) { simpan_pesan('Transaksi tidak ditemukan.', 'error'); alihkan('/transaksi/index.php'); }

$s = $db->prepare('SELECT d.*, l.nama_layanan FROM v_detail_transaksi d JOIN layanan l ON l.id_layanan = d.id_layanan
    WHERE d.id_transaksi = ? ORDER BY d.no_urut');
$s->execute([$id]);
$detail = $s->fetchAll();

$s = $db->prepare('SELECT tk.*, l.nama_layanan FROM tiket tk
    JOIN detail_transaksi d ON d.id_transaksi = tk.id_transaksi AND d.no_urut = tk.no_urut
    JOIN layanan l ON l.id_layanan = d.id_layanan WHERE tk.id_transaksi = ? ORDER BY tk.no_tiket');
$s->execute([$id]);
$tiket = $s->fetchAll();

$total = array_sum(array_column($detail, 'subtotal'));
$judul = 'Detail Transaksi';
$aktif = 'transaksi';
require __DIR__ . '/../layout/header.php';
?>
<p class="jejak"><a href="/transaksi/index.php">Transaksi</a> / Detail</p>
<div class="kepala">
    <h1>Transaksi <?= e($id) ?></h1>
    <a class="tombol tombol-garis" href="/transaksi/index.php">Kembali</a>
</div>
<div class="kartu">
    <div class="kartu-judul">
        <h2><?= e($t['nama_pelanggan']) ?></h2>
        <p class="redup kecil"><?= e(tanggal($t['waktu_transaksi'])) ?> <?= e(substr($t['waktu_transaksi'], 11, 5)) ?> - kasir <?= e($t['nama_kasir']) ?>
            - kanal <?= e($t['kanal_pemesanan']) ?> - <?= e($t['metode_bayar']) ?></p>
        <?php if ($t['id_reservasi']): ?><p class="redup kecil">Pelunasan reservasi <?= e($t['id_reservasi']) ?></p><?php endif; ?>
    </div>
    <div class="tabel-geser">
    <table class="tabel">
        <thead><tr><th>No</th><th>Layanan</th><th class="kanan">Jumlah</th><th class="kanan">Harga satuan</th><th class="kanan">Subtotal</th></tr></thead>
        <tbody>
        <?php foreach ($detail as $d): ?>
        <tr><td><?= e($d['no_urut']) ?></td><td><?= e($d['nama_layanan']) ?></td><td class="kanan"><?= e($d['jumlah']) ?></td>
            <td class="kanan"><?= e(rupiah($d['harga_satuan'])) ?></td><td class="kanan"><?= e(rupiah($d['subtotal'])) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th colspan="4">Total</th><th class="kanan"><?= e(rupiah($total)) ?></th></tr></tfoot>
    </table>
    </div>
</div>
<div class="kartu">
    <div class="kartu-judul"><h2>Tiket (<?= count($tiket) ?>)</h2></div>
    <?php if ($tiket): ?>
    <div class="tabel-geser">
    <table class="tabel">
        <thead><tr><th>No. tiket</th><th>Layanan</th><th>Tgl kunjungan</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($tiket as $k): ?>
        <tr><td><?= e($k['no_tiket']) ?></td><td><?= e($k['nama_layanan']) ?></td><td><?= e(tanggal($k['tgl_kunjungan'])) ?></td><td><?= label_status($k['status_tiket']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php else: ?><div class="kartu-isi redup">Tidak ada tiket (transaksi ini tanpa tiket masuk/wahana).</div><?php endif; ?>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
