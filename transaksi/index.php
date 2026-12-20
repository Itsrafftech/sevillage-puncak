<?php
require_once __DIR__ . '/../config/fungsi.php';
wajib_akses('transaksi');

$cari = trim($_GET['cari'] ?? '');

$s = $db->prepare("SELECT v.*, p.nama AS nama_pelanggan, p.no_telepon, r.id_reservasi
    FROM v_transaksi v
    JOIN pelanggan p ON p.id_pelanggan = v.id_pelanggan
    LEFT JOIN reservasi_penginapan r ON r.id_transaksi = v.id_transaksi
    WHERE (:c = '' OR v.id_transaksi ILIKE :p OR p.nama ILIKE :p
        OR (:h <> '' AND regexp_replace(COALESCE(p.no_telepon, ''), '[^0-9]', '', 'g') LIKE :h))
    ORDER BY v.waktu_transaksi DESC, v.id_transaksi DESC LIMIT 100");
$s->execute(param_cari($cari));
$daftar = $s->fetchAll();

$judul = 'Transaksi';
$aktif = 'transaksi';
require __DIR__ . '/../layout/header.php';
?>
<div class="kepala">
    <div>
        <h1>Transaksi</h1>
        <p class="redup">Penjualan tiket, paket, dan pelunasan reservasi.</p>
    </div>
    <?php if (boleh_tulis('transaksi')): ?><a class="tombol tombol-utama" href="/transaksi/tambah.php">+ Transaksi tiket</a><?php endif; ?>
</div>
<form class="filter" method="get">
    <label class="cari">
        <span class="tersembunyi">Cari kode, nama, atau nomor HP pelanggan</span>
        <?= ikon('cari') ?>
        <input type="text" name="cari" value="<?= e($cari) ?>" placeholder="Cari kode, nama, atau no. HP pelanggan">
    </label>
    <button class="tombol tombol-garis" type="submit">Cari</button>
</form>
<div class="kartu tabel-geser">
<table class="tabel">
    <thead><tr><th>Kode</th><th>Waktu</th><th>Pelanggan</th><th>Kanal</th><th>Metode</th><th class="kanan">Total</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($daftar as $t): ?>
    <tr>
        <td><?= sorot($t['id_transaksi'], $cari) ?></td>
        <td><?= e(tanggal($t['waktu_transaksi'])) ?> <span class="redup kecil"><?= e(substr($t['waktu_transaksi'], 11, 5)) ?></span></td>
        <td><?= $t['nama_pelanggan'] === null ? '(tanpa nama)' : sorot($t['nama_pelanggan'], $cari) ?><?= $t['no_telepon'] ? '<span class="sub-hp">' . sorot_hp($t['no_telepon'], $cari) . '</span>' : '' ?></td>
        <td><?= e($t['kanal_pemesanan']) ?></td>
        <td><?= e($t['metode_bayar']) ?></td>
        <td class="kanan"><?= e(rupiah($t['total_bayar'])) ?></td>
        <td class="aksi">
            <?php if ($t['id_reservasi']): ?><span class="redup kecil">Pelunasan <?= e($t['id_reservasi']) ?></span><?php endif; ?>
            <a href="/transaksi/detail.php?id=<?= e($t['id_transaksi']) ?>">Detail</a>
            <?php if (boleh_tulis('transaksi') && !$t['id_reservasi']): ?>
            <form method="post" action="/transaksi/hapus.php" onsubmit="return confirm('Hapus transaksi ini beserta tiketnya?')">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($t['id_transaksi']) ?>">
                <button class="tombol tombol-bahaya" type="submit">Hapus</button>
            </form>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$daftar): ?><tr><td colspan="7" class="redup">Tidak ada data.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
<p class="jumlah">Menampilkan <?= count($daftar) ?> transaksi</p>
<?php require __DIR__ . '/../layout/footer.php'; ?>
