<?php
require_once __DIR__ . '/../config/fungsi.php';
wajib_akses('pelanggan');

$cari = trim($_GET['cari'] ?? '');

$s = $db->prepare("SELECT * FROM pelanggan
    WHERE (:c = '' OR nama ILIKE :p OR no_telepon ILIKE :p)
    ORDER BY id_pelanggan DESC LIMIT 50");
$s->execute([':c' => $cari, ':p' => '%' . $cari . '%']);
$daftar = $s->fetchAll();

$judul = 'Pelanggan';
$aktif = 'pelanggan';
require __DIR__ . '/../layout/header.php';
?>
<div class="kepala">
    <div>
        <h1>Pelanggan</h1>
        <p class="redup">Data pengunjung OTS, tamu penginapan, dan rombongan.</p>
    </div>
    <?php if (boleh_tulis('pelanggan')): ?><a class="tombol tombol-utama" href="/pelanggan/tambah.php">+ Tambah pelanggan</a><?php endif; ?>
</div>
<form class="filter" method="get">
    <label class="cari">
        <span class="tersembunyi">Cari nama atau no. telepon</span>
        <?= ikon('cari') ?>
        <input type="text" name="cari" value="<?= e($cari) ?>" placeholder="Cari nama atau no. telepon">
    </label>
    <button class="tombol tombol-garis" type="submit">Cari</button>
</form>
<div class="kartu tabel-geser">
<table class="tabel">
    <thead><tr><th>ID</th><th>Nama</th><th>No. telepon</th><th>Jenis</th><th>Rombongan</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($daftar as $p):
        $jenis = [];
        if ($p['is_ots']) $jenis[] = 'OTS';
        if ($p['is_tamu_penginapan']) $jenis[] = 'Tamu penginapan';
        if ($p['is_grup']) $jenis[] = 'Rombongan';
    ?>
    <tr>
        <td><?= e($p['id_pelanggan']) ?></td>
        <td><?= e($p['nama'] ?? '(tanpa nama)') ?></td>
        <td><?= e($p['no_telepon'] ?? '-') ?></td>
        <td><?= e(implode(', ', $jenis)) ?></td>
        <td><?= e($p['nama_rombongan'] ?? '-') ?></td>
        <td class="aksi">
            <?php if (boleh_tulis('pelanggan')): ?>
                <a href="/pelanggan/edit.php?id=<?= e($p['id_pelanggan']) ?>">Edit</a>
                <form method="post" action="/pelanggan/hapus.php" onsubmit="return confirm('Hapus pelanggan ini?')">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($p['id_pelanggan']) ?>">
                    <button class="tombol tombol-bahaya" type="submit">Hapus</button>
                </form>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$daftar): ?><tr><td colspan="6" class="redup">Tidak ada data.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
<p class="jumlah">Menampilkan <?= count($daftar) ?> pelanggan, maksimal 50 data terbaru.</p>
<?php require __DIR__ . '/../layout/footer.php'; ?>
