<?php
require_once __DIR__ . '/../config/fungsi.php';
wajib_akses('reservasi');

$cari = trim($_GET['cari'] ?? '');
$status = $_GET['status'] ?? '';

$s = $db->prepare("SELECT r.*, p.nama AS nama_pelanggan, p.no_telepon, l.nama_layanan, r.tgl_check_out - r.tgl_check_in AS malam
    FROM reservasi_penginapan r
    JOIN pelanggan p ON p.id_pelanggan = r.id_pelanggan
    JOIN layanan l ON l.id_layanan = r.id_layanan
    WHERE (:c = '' OR r.id_reservasi ILIKE :p OR p.nama ILIKE :p
        OR (:h <> '' AND regexp_replace(COALESCE(p.no_telepon, ''), '[^0-9]', '', 'g') LIKE :h))
        AND (:s = '' OR r.status_reservasi = :s)
    ORDER BY r.tgl_check_in DESC, r.id_reservasi DESC LIMIT 100");
$s->execute(param_cari($cari) + [':s' => $status]);
$daftar = $s->fetchAll();

$judul = 'Reservasi';
$aktif = 'reservasi';
require __DIR__ . '/../layout/header.php';
?>
<div class="kepala">
    <div>
        <h1>Reservasi Penginapan</h1>
        <p class="redup">Jadwal unit glamping dan tenda beserta status pembayarannya.</p>
    </div>
    <?php if (boleh_tulis('reservasi')): ?><a class="tombol tombol-utama" href="/reservasi/tambah.php">+ Tambah reservasi</a><?php endif; ?>
</div>
<nav class="tab" aria-label="Filter status">
    <?php foreach (['' => 'Semua', 'Dipesan' => 'Dipesan', 'Dibayar' => 'Dibayar', 'Check-in' => 'Check-in', 'Selesai' => 'Selesai', 'Dibatalkan' => 'Dibatalkan'] as $nilai => $teks): ?>
        <a href="/reservasi/index.php?<?= e(http_build_query(['status' => $nilai, 'cari' => $cari])) ?>"<?= $status === $nilai ? ' class="aktif" aria-current="page"' : '' ?>><?= $teks ?></a>
    <?php endforeach; ?>
</nav>
<form class="filter" method="get">
    <input type="hidden" name="status" value="<?= e($status) ?>">
    <label class="cari">
        <span class="tersembunyi">Cari kode, nama, atau nomor HP pelanggan</span>
        <?= ikon('cari') ?>
        <input type="text" name="cari" value="<?= e($cari) ?>" placeholder="Cari kode, nama, atau no. HP pelanggan">
    </label>
    <button class="tombol tombol-garis" type="submit">Cari</button>
</form>
<div class="kartu tabel-geser">
<table class="tabel">
    <thead><tr><th>Kode</th><th>Pelanggan</th><th>Unit</th><th>Check-in</th><th>Check-out</th><th class="kanan">Tamu</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($daftar as $r): ?>
    <tr>
        <td><?= sorot($r['id_reservasi'], $cari) ?></td>
        <td><?= sorot($r['nama_pelanggan'], $cari) ?><?= $r['no_telepon'] ? '<span class="sub-hp">' . sorot_hp($r['no_telepon'], $cari) . '</span>' : '' ?></td>
        <td><?= e($r['nama_layanan'] . ' #' . $r['no_unit']) ?></td>
        <td><?= e(tanggal($r['tgl_check_in'])) ?></td>
        <td><?= e(tanggal($r['tgl_check_out'])) ?> <span class="redup kecil">(<?= e($r['malam']) ?> malam)</span></td>
        <td class="kanan"><?= e($r['jumlah_tamu']) ?></td>
        <td><?= label_status($r['status_reservasi']) ?></td>
        <td class="aksi">
            <?php if (boleh_tulis('reservasi')): ?>
                <a href="/reservasi/edit.php?id=<?= e($r['id_reservasi']) ?>">Edit</a>
                <?php if (in_array($r['status_reservasi'], ['Dipesan', 'Dibatalkan'], true)): ?>
                <form method="post" action="/reservasi/hapus.php" onsubmit="return confirm('Hapus reservasi ini?')">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($r['id_reservasi']) ?>">
                    <button class="tombol tombol-bahaya" type="submit">Hapus</button>
                </form>
                <?php endif; ?>
            <?php endif; ?>
            <?php if (pengguna()['peran'] === 'Finance' && $r['status_reservasi'] === 'Dipesan'): ?>
                <a href="/reservasi/bayar.php?id=<?= e($r['id_reservasi']) ?>">Bayar</a>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$daftar): ?><tr><td colspan="8" class="redup">Tidak ada data.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
<p class="jumlah">Menampilkan <?= count($daftar) ?> reservasi</p>
<?php require __DIR__ . '/../layout/footer.php'; ?>
