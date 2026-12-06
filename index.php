<?php
// Dashboard: angka ringkas sesuai peran + tautan menu.
require_once __DIR__ . '/config/fungsi.php';
wajib_login();

// Fungsi kecil: ambil satu angka dari query
function angka($sql) { global $db; return $db->query($sql)->fetchColumn(); }

$kartu = [];
if (boleh_menu('pelanggan')) {
    $kartu[] = ['Total pelanggan', angka('SELECT COUNT(*) FROM pelanggan'), '/pelanggan/index.php'];
    $kartu[] = ['Pelanggan OTS', angka('SELECT COUNT(*) FROM pelanggan WHERE is_ots'), '/pelanggan/index.php'];
}
if (boleh_menu('reservasi')) {
    $kartu[] = ['Reservasi aktif (Dipesan/Dibayar/Check-in)',
        angka("SELECT COUNT(*) FROM reservasi_penginapan WHERE status_reservasi IN ('Dipesan','Dibayar','Check-in')"), '/reservasi/index.php'];
    $kartu[] = ['Menunggu pembayaran', angka("SELECT COUNT(*) FROM reservasi_penginapan WHERE status_reservasi = 'Dipesan'"), '/reservasi/index.php?status=Dipesan'];
}
if (boleh_menu('transaksi')) {
    $kartu[] = ['Transaksi bulan ini', angka("SELECT COUNT(*) FROM transaksi WHERE date_trunc('month', waktu_transaksi) = date_trunc('month', CURRENT_DATE)"), '/transaksi/index.php'];
}
if (boleh_menu('laporan')) {
    $kartu[] = ['Pendapatan bulan ini', rupiah(angka("SELECT COALESCE(SUM(total_bayar),0) FROM v_transaksi WHERE date_trunc('month', waktu_transaksi) = date_trunc('month', CURRENT_DATE)")), '/laporan/index.php'];
}
$kartu = array_slice($kartu, 0, 4);

$judul = 'Dashboard';
$aktif = 'dashboard';
require __DIR__ . '/layout/header.php';
?>
<h1>Halo, <?= e(user()['nama']) ?></h1>
<p class="redup">Anda masuk sebagai <?= e(user()['peran']) ?>.</p>

<div class="grid-kartu">
    <?php foreach ($kartu as $k): ?>
        <a class="kotak kartu" href="<?= e($k[2]) ?>">
            <span class="redup"><?= e($k[0]) ?></span>
            <strong><?= e($k[1]) ?></strong>
        </a>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
