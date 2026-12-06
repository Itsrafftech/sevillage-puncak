<?php
// Daftar transaksi + cari kode / nama pelanggan.
require_once __DIR__ . '/../config/fungsi.php';
wajib_akses('transaksi');

$cari = trim($_GET['cari'] ?? '');

// v_transaksi sudah menghitung total_bayar per transaksi
$s = $db->prepare("SELECT v.*, p.nama AS nama_pelanggan, r.id_reservasi
    FROM v_transaksi v
    JOIN pelanggan p ON p.id_pelanggan = v.id_pelanggan
    LEFT JOIN reservasi_penginapan r ON r.id_transaksi = v.id_transaksi
    WHERE (:c = '' OR v.id_transaksi ILIKE :p OR p.nama ILIKE :p)
    ORDER BY v.waktu_transaksi DESC, v.id_transaksi DESC LIMIT 100");
$s->execute([':c' => $cari, ':p' => '%' . $cari . '%']);
$daftar = $s->fetchAll();

$judul = 'Transaksi';
$aktif = 'transaksi';
require __DIR__ . '/../layout/header.php';
?>
<h1>Transaksi</h1>
<form class="filter" method="get">
    <label>Cari kode / nama pelanggan <input type="text" name="cari" value="<?= e($cari) ?>"></label>
    <button type="submit">Cari</button>
    <?php if (boleh_tulis('transaksi')): ?><a class="tombol biasa" href="/transaksi/tambah.php">+ Transaksi tiket</a><?php endif; ?>
</form>
<div class="kotak tabel-wrap">
<table>
    <tr><th>Kode</th><th>Waktu</th><th>Pelanggan</th><th>Kanal</th><th>Metode</th><th class="kanan">Total</th><th></th></tr>
    <?php foreach ($daftar as $t): ?>
    <tr>
        <td><?= e($t['id_transaksi']) ?></td>
        <td><?= e(tanggal($t['waktu_transaksi'])) ?> <span class="redup kecil"><?= e(substr($t['waktu_transaksi'], 11, 5)) ?></span></td>
        <td><?= e($t['nama_pelanggan']) ?></td>
        <td><?= e($t['kanal_pemesanan']) ?></td>
        <td><?= e($t['metode_bayar']) ?></td>
        <td class="kanan"><?= e(rupiah($t['total_bayar'])) ?></td>
        <td class="aksi">
            <?php if ($t['id_reservasi']): ?><span class="redup kecil">Pelunasan <?= e($t['id_reservasi']) ?></span><?php endif; ?>
            <a class="tombol biasa" href="/transaksi/detail.php?id=<?= e($t['id_transaksi']) ?>">Detail</a>
            <?php if (boleh_tulis('transaksi') && !$t['id_reservasi']): ?>
            <form method="post" action="/transaksi/hapus.php" onsubmit="return confirm('Hapus transaksi ini beserta tiketnya?')">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($t['id_transaksi']) ?>">
                <button class="bahaya" type="submit">Hapus</button>
            </form>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$daftar): ?><tr><td colspan="7" class="redup">Tidak ada data.</td></tr><?php endif; ?>
</table>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
