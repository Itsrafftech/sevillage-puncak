<?php
require_once __DIR__ . '/config/fungsi.php';
wajib_login();

function angka($sql) { global $db; return $db->query($sql)->fetchColumn(); }
function baris($sql) { global $db; return $db->query($sql)->fetchAll(); }

$peran = pengguna()['peran'];
$hari_ini = 'waktu_transaksi::date = CURRENT_DATE';
$bulan_ini = "date_trunc('month', waktu_transaksi) = date_trunc('month', CURRENT_DATE)";
$pengunjung = "SELECT COALESCE(SUM(d.jumlah), 0) FROM detail_transaksi d
    JOIN transaksi t ON t.id_transaksi = d.id_transaksi
    JOIN layanan l ON l.id_layanan = d.id_layanan
    JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
    WHERE l.jenis_layanan IN ('Tiket Masuk', 'Paket')";
$pendapatan = 'SELECT COALESCE(SUM(total_bayar), 0) FROM v_transaksi WHERE ';

$per_status = $db->query('SELECT status_reservasi, COUNT(*) FROM reservasi_penginapan GROUP BY status_reservasi')->fetchAll(PDO::FETCH_KEY_PAIR);
$dipesan = $per_status['Dipesan'] ?? 0;
$dibayar = $per_status['Dibayar'] ?? 0;
$menginap = $per_status['Check-in'] ?? 0;

$unit = [];
if ($peran === 'Front Office' || $peran === 'Manajer') {
    $unit = baris("SELECT l.nama_layanan, u.no_unit, u.status_unit FROM unit_penginapan u
        JOIN layanan l ON l.id_layanan = u.id_layanan
        ORDER BY u.status_unit = 'Tersedia', u.id_layanan, u.no_unit");
}
$per_unit = array_count_values(array_column($unit, 'status_unit'));

$reservasi = "SELECT r.id_reservasi, p.nama, l.nama_layanan, r.no_unit, r.tgl_check_in, r.status_reservasi
    FROM reservasi_penginapan r
    JOIN pelanggan p ON p.id_pelanggan = r.id_pelanggan
    JOIN layanan l ON l.id_layanan = r.id_layanan
    WHERE r.status_reservasi IN (%s) ORDER BY r.tgl_check_in, r.id_reservasi LIMIT 8";

if ($peran === 'Front Office') {
    $kartu = [
        ['Reservasi Dipesan', $dipesan, 'menunggu pembayaran', '/reservasi/index.php?status=Dipesan'],
        ['Dibayar belum check-in', $dibayar, 'reservasi', '/reservasi/index.php?status=Dibayar'],
        ['Sedang Check-in', $menginap, 'reservasi', '/reservasi/index.php?status=Check-in'],
        ['Unit Perawatan', $per_unit['Perawatan'] ?? 0, 'dari ' . count($unit) . ' unit', '/reservasi/index.php'],
    ];
    $ringkas = "$dibayar reservasi menunggu check-in dan $menginap sedang menginap.";
    $aksi = ['Tambah reservasi', '/reservasi/tambah.php'];
    $tindak = baris(sprintf($reservasi, "'Dipesan', 'Dibayar', 'Check-in'"));
} elseif ($peran === 'Ticketing') {
    $transaksi_hari = angka("SELECT COUNT(*) FROM transaksi WHERE $hari_ini");
    $pendapatan_hari = rupiah(angka($pendapatan . $hari_ini));
    $kartu = [
        ['Transaksi hari ini', $transaksi_hari, 'transaksi', '/transaksi/index.php'],
        ['Pendapatan hari ini', $pendapatan_hari, 'semua metode bayar', '/transaksi/index.php'],
        ['Pengunjung OTS hari ini', angka("$pengunjung AND p.is_ots AND $hari_ini"), 'tiket masuk dan peserta paket', '/pelanggan/index.php'],
        ['Paket rombongan bulan ini', angka("SELECT COUNT(*) FROM detail_transaksi d
            JOIN transaksi t ON t.id_transaksi = d.id_transaksi
            JOIN layanan l ON l.id_layanan = d.id_layanan
            WHERE l.jenis_layanan = 'Paket' AND $bulan_ini"), 'paket terjual', '/transaksi/index.php'],
    ];
    $ringkas = "$transaksi_hari transaksi hari ini dengan pendapatan $pendapatan_hari.";
    $aksi = ['Transaksi baru', '/transaksi/tambah.php'];
    $tindak = baris("SELECT k.id_transaksi, p.nama, k.tgl_kunjungan, COUNT(*) AS jumlah_tiket
        FROM tiket k
        JOIN transaksi t ON t.id_transaksi = k.id_transaksi
        JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
        WHERE k.status_tiket = 'Aktif' AND k.tgl_kunjungan >= CURRENT_DATE
        GROUP BY k.id_transaksi, p.nama, k.tgl_kunjungan
        ORDER BY k.tgl_kunjungan, k.id_transaksi LIMIT 8");
} elseif ($peran === 'Finance') {
    $kartu = [
        ['Menunggu pembayaran', $dipesan, 'reservasi', '/reservasi/index.php?status=Dipesan'],
        ['Pendapatan hari ini', rupiah(angka($pendapatan . $hari_ini)), 'semua metode bayar', '/laporan/index.php'],
        ['Pendapatan bulan ini', rupiah(angka($pendapatan . $bulan_ini)), 'semua metode bayar', '/laporan/index.php'],
        ['Transaksi bulan ini', angka("SELECT COUNT(*) FROM transaksi WHERE $bulan_ini"), 'transaksi', '/transaksi/index.php'],
    ];
    $ringkas = "$dipesan reservasi menunggu pembayaran.";
    $aksi = ['Catat pembayaran', '/reservasi/index.php?status=Dipesan'];
    $tindak = baris(sprintf($reservasi, "'Dipesan'"));
} else {
    $pendapatan_bulan = rupiah(angka($pendapatan . $bulan_ini));
    $aktif_total = $dipesan + $dibayar + $menginap;
    $terisi = $per_unit['Terisi'] ?? 0;
    $kartu = [
        ['Pendapatan bulan ini', $pendapatan_bulan, 'semua metode bayar', '/laporan/index.php'],
        ['Okupansi unit hari ini', round($terisi / max(count($unit), 1) * 100) . '%', "$terisi dari " . count($unit) . ' unit terisi', '/reservasi/index.php?status=Check-in'],
        ['Reservasi aktif', $aktif_total, 'Dipesan, Dibayar, Check-in', '/reservasi/index.php'],
        ['Pengunjung bulan ini', angka("$pengunjung AND $bulan_ini"), 'tiket masuk dan peserta paket', '/laporan/index.php'],
    ];
    $ringkas = "$aktif_total reservasi aktif dan pendapatan bulan ini $pendapatan_bulan.";
    $aksi = null;
    $tindak = baris(sprintf($reservasi, "'Dipesan', 'Dibayar', 'Check-in'"));
}

$nama_hari = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
$nama_bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$tanggal_ini = $nama_hari[date('N') - 1] . ', ' . date('j') . ' ' . $nama_bulan[date('n') - 1] . ' ' . date('Y');
$jam = (int)date('G');
if ($jam >= 4 && $jam < 11) $waktu = 'pagi';
elseif ($jam >= 11 && $jam < 15) $waktu = 'siang';
elseif ($jam >= 15 && $jam < 18) $waktu = 'sore';
else $waktu = 'malam';
$nama_depan = explode(' ', pengguna()['nama'])[0];

$judul = 'Dashboard';
$aktif = 'dashboard';
require __DIR__ . '/layout/header.php';
?>
<div class="banner">
    <img src="/assets/img/sevillage-taman.jpg" alt="Taman dan deretan glamping Sevillage" width="650" height="366" loading="lazy">
    <div class="banner-teks">
        <p><?= e($tanggal_ini) ?></p>
        <h1>Selamat <?= $waktu ?>, <?= e($nama_depan) ?></h1>
        <p><?= e($ringkas) ?></p>
    </div>
    <?php if ($aksi): ?><a class="tombol banner-aksi" href="<?= e($aksi[1]) ?>"><?= e($aksi[0]) ?></a><?php endif; ?>
</div>

<?php if (boleh_menu('pelanggan')): ?>
<form class="panel-cari panel-cari-dashboard" method="get" action="/pelanggan/index.php" role="search">
    <label for="cari-cepat">Cari pelanggan cepat</label>
    <div class="panel-cari-isi">
        <div class="cari">
            <?= ikon('cari') ?>
            <input id="cari-cepat" type="text" name="cari" placeholder="Ketik nama atau nomor HP pelanggan">
        </div>
        <button class="tombol tombol-utama" type="submit">Cari</button>
    </div>
</form>
<?php endif; ?>

<div class="ringkasan">
    <?php foreach ($kartu as $k): ?>
        <a class="kartu angka" href="<?= e($k[3]) ?>">
            <span><?= e($k[0]) ?></span>
            <strong><?= e($k[1]) ?></strong>
            <span><?= e($k[2]) ?></span>
        </a>
    <?php endforeach; ?>
</div>

<div class="<?= $unit ? 'dua-kolom' : '' ?>">
    <section class="kartu">
        <div class="kartu-judul"><h2>Perlu ditindaklanjuti</h2></div>
        <div class="tabel-geser">
        <table class="tabel">
            <?php if ($peran === 'Ticketing'): ?>
                <thead><tr><th>Transaksi</th><th>Pelanggan</th><th>Tgl kunjungan</th><th class="kanan">Tiket aktif</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($tindak as $r): ?>
                    <tr>
                        <td><?= e($r['id_transaksi']) ?></td>
                        <td><?= e($r['nama'] ?? '(tanpa nama)') ?></td>
                        <td><?= e(tanggal($r['tgl_kunjungan'])) ?></td>
                        <td class="kanan"><?= e($r['jumlah_tiket']) ?></td>
                        <td class="aksi"><a href="/transaksi/detail.php?id=<?= e($r['id_transaksi']) ?>">Detail</a></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <thead><tr><th>Kode</th><th>Pelanggan</th><th>Unit</th><th>Check-in</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($tindak as $r): ?>
                    <tr>
                        <td><?= e($r['id_reservasi']) ?></td>
                        <td><?= e($r['nama']) ?></td>
                        <td><?= e($r['nama_layanan'] . ' #' . $r['no_unit']) ?></td>
                        <td><?= e(tanggal($r['tgl_check_in'])) ?></td>
                        <td><?= label_status($r['status_reservasi']) ?></td>
                        <td class="aksi">
                            <?php if ($peran === 'Front Office'): ?><a href="/reservasi/edit.php?id=<?= e($r['id_reservasi']) ?>">Buka</a><?php endif; ?>
                            <?php if ($peran === 'Finance'): ?><a href="/reservasi/bayar.php?id=<?= e($r['id_reservasi']) ?>">Bayar</a><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            <?php if (!$tindak): ?><tr><td colspan="6" class="redup">Tidak ada yang perlu ditindaklanjuti.</td></tr><?php endif; ?>
                </tbody>
        </table>
        </div>
    </section>
    <?php if ($unit): ?>
    <section class="kartu">
        <div class="kartu-judul"><h2>Unit hari ini</h2></div>
        <div class="gulir" tabindex="0">
            <ul class="daftar-unit">
                <?php foreach ($unit as $x): ?>
                    <li><span><?= e($x['nama_layanan'] . ' #' . $x['no_unit']) ?></span><?= label_status($x['status_unit']) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
