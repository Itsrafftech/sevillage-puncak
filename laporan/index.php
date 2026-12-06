<?php
// Laporan pendapatan per periode (berdasarkan waktu transaksi).
require_once __DIR__ . '/../config/fungsi.php';
wajib_akses('laporan');

// Default: bulan ini. Tombol "Semua waktu" mengosongkan batas tanggal.
$semua_waktu = isset($_GET['semua']);
$dari   = $_GET['dari']   ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-t');
$galat = '';
if (!$semua_waktu && (!tanggal_valid($dari) || !tanggal_valid($sampai))) {
    $galat = 'Tanggal tidak valid, memakai bulan ini.';
    $dari = date('Y-m-01'); $sampai = date('Y-m-t');
}
if (!$semua_waktu && $dari > $sampai) {
    $galat = 'Tanggal "Dari" harus sebelum "Sampai".';
    [$dari, $sampai] = [$sampai, $dari];
}
// Rentang untuk query (NULL = tanpa batas); sampai dibuat eksklusif +1 hari agar jam di hari terakhir ikut
$p_dari   = $semua_waktu ? null : $dari;
$p_sampai = $semua_waktu ? null : date('Y-m-d', strtotime($sampai . ' +1 day'));

$rentang = "(CAST(:d AS DATE) IS NULL OR t.waktu_transaksi >= CAST(:d AS DATE))
        AND (CAST(:s AS DATE) IS NULL OR t.waktu_transaksi < CAST(:s AS DATE))";

// 1. Total pendapatan
$q = $db->prepare("SELECT COALESCE(SUM(v.total_bayar), 0) AS total, COUNT(*) AS jml
    FROM v_transaksi v JOIN transaksi t ON t.id_transaksi = v.id_transaksi WHERE $rentang");
$q->execute([':d' => $p_dari, ':s' => $p_sampai]);
$total = $q->fetch();

// 2. Per jenis layanan
$q = $db->prepare("SELECT l.jenis_layanan AS nama, SUM(d.jumlah) AS jumlah, SUM(d.jumlah * d.harga_satuan) AS total
    FROM detail_transaksi d JOIN transaksi t ON t.id_transaksi = d.id_transaksi JOIN layanan l ON l.id_layanan = d.id_layanan
    WHERE $rentang GROUP BY l.jenis_layanan ORDER BY total DESC");
$q->execute([':d' => $p_dari, ':s' => $p_sampai]);
$per_jenis = $q->fetchAll();

// 3. Per metode bayar
$q = $db->prepare("SELECT v.metode_bayar AS nama, COUNT(*) AS jumlah, SUM(v.total_bayar) AS total
    FROM v_transaksi v JOIN transaksi t ON t.id_transaksi = v.id_transaksi WHERE $rentang
    GROUP BY v.metode_bayar ORDER BY total DESC");
$q->execute([':d' => $p_dari, ':s' => $p_sampai]);
$per_metode = $q->fetchAll();

// 4. Jumlah pengunjung (tiket) per wahana, memakai tanggal kunjungan
$q = $db->prepare("SELECT l.nama_layanan AS nama, COUNT(*) AS jumlah
    FROM tiket k JOIN detail_transaksi d ON d.id_transaksi = k.id_transaksi AND d.no_urut = k.no_urut
    JOIN layanan l ON l.id_layanan = d.id_layanan
    WHERE l.jenis_layanan = 'Wahana' AND k.status_tiket <> 'Dibatalkan'
      AND (CAST(:d AS DATE) IS NULL OR k.tgl_kunjungan >= CAST(:d AS DATE))
      AND (CAST(:s AS DATE) IS NULL OR k.tgl_kunjungan < CAST(:s AS DATE))
    GROUP BY l.nama_layanan ORDER BY jumlah DESC");
$q->execute([':d' => $p_dari, ':s' => $p_sampai]);
$per_wahana = $q->fetchAll();

$judul = 'Laporan';
$aktif = 'laporan';
require __DIR__ . '/../layout/header.php';
?>
<h1>Laporan Pendapatan</h1>
<?php if ($galat): ?><div class="pesan pesan-error"><?= e($galat) ?></div><?php endif; ?>
<form class="filter" method="get">
    <label>Dari <input type="date" name="dari" value="<?= e($dari) ?>"></label>
    <label>Sampai <input type="date" name="sampai" value="<?= e($sampai) ?>"></label>
    <button type="submit">Tampilkan</button>
    <a class="tombol biasa" href="/laporan/index.php?semua=1">Semua waktu</a>
</form>
<p class="redup">Periode: <?= $semua_waktu ? 'semua waktu' : e(tanggal($dari) . ' s/d ' . tanggal($sampai)) ?></p>

<div class="grid-kartu">
    <div class="kotak kartu"><span class="redup">Total pendapatan</span><strong><?= e(rupiah($total['total'])) ?></strong></div>
    <div class="kotak kartu"><span class="redup">Jumlah transaksi</span><strong><?= e($total['jml']) ?></strong></div>
</div>

<?php
// Tabel kecil yang dipakai tiga kali: judul, label kolom, data
function tabel_laporan($judul, $label, $data, $dengan_total = true) { ?>
<div class="kotak tabel-wrap">
    <h2><?= e($judul) ?></h2>
    <table>
        <tr><th><?= e($label) ?></th><th class="kanan">Jumlah</th><?php if ($dengan_total): ?><th class="kanan">Total</th><?php endif; ?></tr>
        <?php foreach ($data as $r): ?>
        <tr><td><?= e($r['nama']) ?></td><td class="kanan"><?= e($r['jumlah']) ?></td>
            <?php if ($dengan_total): ?><td class="kanan"><?= e(rupiah($r['total'])) ?></td><?php endif; ?></tr>
        <?php endforeach; ?>
        <?php if (!$data): ?><tr><td colspan="3" class="redup">Tidak ada data pada periode ini.</td></tr><?php endif; ?>
    </table>
</div>
<?php }
tabel_laporan('Pendapatan per jenis layanan', 'Jenis layanan', $per_jenis);
tabel_laporan('Pendapatan per metode bayar', 'Metode bayar', $per_metode);
tabel_laporan('Pengunjung per wahana (tiket, berdasarkan tanggal kunjungan)', 'Wahana', $per_wahana, false);
?>
<?php require __DIR__ . '/../layout/footer.php'; ?>
