<?php
// Daftar reservasi + cari kode/nama pelanggan + filter status.
require_once __DIR__ . '/../config/fungsi.php';
wajib_akses('reservasi');

$cari = trim($_GET['cari'] ?? '');
$status = $_GET['status'] ?? '';

$s = $db->prepare("SELECT r.*, p.nama AS nama_pelanggan, l.nama_layanan, r.tgl_check_out - r.tgl_check_in AS malam
    FROM reservasi_penginapan r
    JOIN pelanggan p ON p.id_pelanggan = r.id_pelanggan
    JOIN layanan l ON l.id_layanan = r.id_layanan
    WHERE (:c = '' OR r.id_reservasi ILIKE :p OR p.nama ILIKE :p)
      AND (:s = '' OR r.status_reservasi = :s)
    ORDER BY r.tgl_check_in DESC, r.id_reservasi DESC LIMIT 100");
$s->execute([':c' => $cari, ':p' => '%' . $cari . '%', ':s' => $status]);
$daftar = $s->fetchAll();

$judul = 'Reservasi';
$aktif = 'reservasi';
require __DIR__ . '/../layout/header.php';
?>
<h1>Reservasi Penginapan</h1>
<form class="filter" method="get">
    <label>Cari kode / nama pelanggan <input type="text" name="cari" value="<?= e($cari) ?>"></label>
    <label>Status
        <select name="status">
            <option value="">Semua</option>
            <?php foreach (['Dipesan', 'Dibayar', 'Check-in', 'Selesai', 'Dibatalkan'] as $st): ?>
                <option <?= $st === $status ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit">Cari</button>
    <?php if (boleh_tulis('reservasi')): ?><a class="tombol biasa" href="/reservasi/tambah.php">+ Tambah reservasi</a><?php endif; ?>
</form>
<div class="kotak tabel-wrap">
<table>
    <tr><th>Kode</th><th>Pelanggan</th><th>Unit</th><th>Check-in</th><th>Check-out</th><th>Tamu</th><th>Status</th><th></th></tr>
    <?php foreach ($daftar as $r): ?>
    <tr>
        <td><?= e($r['id_reservasi']) ?></td>
        <td><?= e($r['nama_pelanggan']) ?></td>
        <td><?= e($r['nama_layanan'] . ' #' . $r['no_unit']) ?></td>
        <td><?= e(tanggal($r['tgl_check_in'])) ?></td>
        <td><?= e(tanggal($r['tgl_check_out'])) ?> <span class="redup kecil">(<?= e($r['malam']) ?> malam)</span></td>
        <td><?= e($r['jumlah_tamu']) ?></td>
        <td><?= badge($r['status_reservasi']) ?></td>
        <td class="aksi">
            <?php if (boleh_tulis('reservasi')): ?>
                <a class="tombol biasa" href="/reservasi/edit.php?id=<?= e($r['id_reservasi']) ?>">Edit</a>
                <?php if (in_array($r['status_reservasi'], ['Dipesan', 'Dibatalkan'], true)): ?>
                <form method="post" action="/reservasi/hapus.php" onsubmit="return confirm('Hapus reservasi ini?')">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($r['id_reservasi']) ?>">
                    <button class="bahaya" type="submit">Hapus</button>
                </form>
                <?php endif; ?>
            <?php endif; ?>
            <?php if (user()['peran'] === 'Finance' && $r['status_reservasi'] === 'Dipesan'): ?>
                <a class="tombol" href="/reservasi/bayar.php?id=<?= e($r['id_reservasi']) ?>">Bayar</a>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$daftar): ?><tr><td colspan="8" class="redup">Tidak ada data.</td></tr><?php endif; ?>
</table>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
