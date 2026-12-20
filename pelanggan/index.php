<?php
require_once __DIR__ . '/../config/fungsi.php';
wajib_akses('pelanggan');

$cari = trim($_GET['cari'] ?? '');

$syarat = "(:c = '' OR nama ILIKE :p
    OR (:h <> '' AND regexp_replace(COALESCE(no_telepon, ''), '[^0-9]', '', 'g') LIKE :h))";
$param = param_cari($cari);

$s = $db->prepare("SELECT * FROM pelanggan WHERE $syarat ORDER BY id_pelanggan DESC LIMIT 50");
$s->execute($param);
$daftar = $s->fetchAll();

$h = $db->prepare("SELECT COUNT(*) FROM pelanggan WHERE $syarat");
$h->execute($param);
$total = (int)$h->fetchColumn();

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
<form class="panel-cari" method="get" role="search">
    <label for="cari-pelanggan">Cari pelanggan berdasarkan nama atau nomor HP</label>
    <div class="panel-cari-isi">
        <div class="cari">
            <?= ikon('cari') ?>
            <input id="cari-pelanggan" type="text" name="cari" value="<?= e($cari) ?>" placeholder="Contoh: Rizki atau 0812 0000 0001" autofocus>
        </div>
        <button class="tombol tombol-utama" type="submit">Cari</button>
    </div>
    <p class="redup kecil">Nomor HP boleh ditulis dengan spasi, tanda hubung, atau awalan +62.</p>
</form>
<?php if ($cari !== ''): ?>
<div class="hasil-cari">
    <span>Ditemukan <strong><?= $total ?></strong> pelanggan untuk &ldquo;<?= e($cari) ?>&rdquo;</span>
    <a href="/pelanggan/index.php">Hapus pencarian</a>
</div>
<?php endif; ?>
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
        <td><?= $p['nama'] === null ? '(tanpa nama)' : sorot($p['nama'], $cari) ?></td>
        <td><?= sorot_hp($p['no_telepon'], $cari) ?></td>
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
<p class="jumlah">Menampilkan <?= count($daftar) ?> dari <?= $total ?> pelanggan, maksimal 50 data terbaru.</p>
<?php require __DIR__ . '/../layout/footer.php'; ?>
