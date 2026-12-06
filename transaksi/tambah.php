<?php
// Transaksi tiket: pelanggan, tanggal kunjungan, metode, kanal, 3 baris layanan.
// Harga diambil otomatis dari tarif yang berlaku pada tanggal kunjungan.
require_once __DIR__ . '/../config/fungsi.php';
wajib_tulis('transaksi');

const BARIS = 3;
$galat = [];
$v = [
    'id_pelanggan' => $_GET['pelanggan'] ?? '', 'tgl' => date('Y-m-d'),
    'metode_bayar' => 'Tunai', 'kanal' => 'Loket',
    'baris' => array_fill(0, BARIS, ['layanan' => '', 'jumlah' => '']),
];

// Daftar layanan aktif + info tambahan (min_pax paket, status wahana)
$layanan = $db->query("SELECT l.id_layanan, l.nama_layanan, l.jenis_layanan, p.min_pax, w.status_operasional
    FROM layanan l LEFT JOIN paket p ON p.id_layanan = l.id_layanan LEFT JOIN wahana w ON w.id_layanan = l.id_layanan
    WHERE l.status_aktif ORDER BY l.id_layanan")->fetchAll();
$peta = [];
foreach ($layanan as $l) $peta[$l['id_layanan']] = $l;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $v['id_pelanggan'] = $_POST['id_pelanggan'] ?? '';
    $v['tgl'] = $_POST['tgl'] ?? '';
    $v['metode_bayar'] = $_POST['metode_bayar'] ?? '';
    $v['kanal'] = $_POST['kanal'] ?? '';
    $item = [];   // baris yang terisi
    for ($i = 0; $i < BARIS; $i++) {
        $l = $_POST['layanan'][$i] ?? '';
        $j = trim($_POST['jumlah'][$i] ?? '');
        $v['baris'][$i] = ['layanan' => $l, 'jumlah' => $j];
        if ($l === '' && $j === '') continue;   // baris kosong diabaikan
        $item[] = ['layanan' => $l, 'jumlah' => $j];
    }

    // --- Validasi ---
    $s = $db->prepare('SELECT 1 FROM pelanggan WHERE id_pelanggan = ?');
    $s->execute([$v['id_pelanggan']]);
    if (!$s->fetchColumn()) $galat[] = 'Pelanggan belum dipilih.';
    if (!tanggal_valid($v['tgl'])) $galat[] = 'Tanggal kunjungan tidak valid.';
    if (!in_array($v['metode_bayar'], ['Tunai', 'Transfer', 'Debit'], true)) $galat[] = 'Metode bayar tidak valid.';
    if (!in_array($v['kanal'], ['Loket', 'WhatsApp', 'Tiket.com'], true)) $galat[] = 'Kanal penjualan tidak valid.';
    if (!$item) $galat[] = 'Isi minimal satu baris layanan.';

    $baris_ok = [];
    if (!$galat) {
        foreach ($item as $n => $b) {
            $no = $n + 1;
            $l = $peta[$b['layanan']] ?? null;
            if (!$l) { $galat[] = "Baris $no: pilih layanan."; continue; }
            if (!ctype_digit($b['jumlah']) || (int)$b['jumlah'] < 1 || (int)$b['jumlah'] > 1000) { $galat[] = "Baris $no: jumlah harus angka 1 - 1000."; continue; }
            $jml = (int)$b['jumlah'];
            if ($l['jenis_layanan'] === 'Paket' && $jml < $l['min_pax']) {
                $galat[] = "Baris $no: {$l['nama_layanan']} minimal {$l['min_pax']} orang (min_pax)."; continue;
            }
            if ($l['jenis_layanan'] === 'Wahana' && $l['status_operasional'] !== 'Beroperasi') {
                $galat[] = "Baris $no: wahana {$l['nama_layanan']} sedang {$l['status_operasional']}."; continue;
            }
            if ($v['kanal'] === 'Tiket.com' && $l['jenis_layanan'] !== 'Penginapan') {
                $galat[] = "Baris $no: kanal Tiket.com hanya untuk layanan penginapan."; continue;
            }
            $harga = cari_harga($l['id_layanan'], $v['tgl']);
            if ($harga === null) { $galat[] = "Baris $no: tarif {$l['nama_layanan']} belum tersedia pada " . tanggal($v['tgl']) . '.'; continue; }
            $baris_ok[] = ['l' => $l, 'jumlah' => $jml, 'harga' => $harga];
        }
    }

    // --- Simpan transaksi + detail + tiket dalam satu transaction ---
    if (!$galat) {
        try {
            $db->beginTransaction();
            $idt = id_baru('transaksi', 'id_transaksi', 'T', 3);
            $db->prepare('INSERT INTO transaksi (id_transaksi, id_pelanggan, id_karyawan, kanal_pemesanan, metode_bayar) VALUES (?, ?, ?, ?, ?)')
               ->execute([$idt, $v['id_pelanggan'], user()['id'], $v['kanal'], $v['metode_bayar']]);

            $insD = $db->prepare('INSERT INTO detail_transaksi (id_transaksi, no_urut, id_layanan, jumlah, harga_satuan) VALUES (?, ?, ?, ?, ?)');
            $insT = $db->prepare('INSERT INTO tiket (no_tiket, id_transaksi, no_urut, tgl_kunjungan) VALUES (?, ?, ?, ?)');
            // nomor tiket terakhir dicari sekali, lalu dinaikkan di PHP
            $terakhir = (int)substr(id_baru('tiket', 'no_tiket', 'TK', 4), 3) - 1;
            foreach ($baris_ok as $n => $b) {
                $no = $n + 1;
                $insD->execute([$idt, $no, $b['l']['id_layanan'], $b['jumlah'], $b['harga']]);
                // Satu tiket per orang, hanya untuk tiket masuk dan wahana
                if (in_array($b['l']['jenis_layanan'], ['Tiket Masuk', 'Wahana'], true)) {
                    for ($k = 0; $k < $b['jumlah']; $k++) {
                        $terakhir++;
                        $insT->execute(['TK-' . str_pad((string)$terakhir, 4, '0', STR_PAD_LEFT), $idt, $no, $v['tgl']]);
                    }
                }
            }
            $db->commit();
            flash("Transaksi $idt berhasil disimpan.");
            redirect('/transaksi/detail.php?id=' . urlencode($idt));
        } catch (PDOException $ex) {
            if ($db->inTransaction()) $db->rollBack();
            $galat[] = pesan_db($ex);
        }
    }
}

$pelanggan = $db->query('SELECT id_pelanggan, nama, is_ots FROM pelanggan ORDER BY id_pelanggan DESC LIMIT 300')->fetchAll();
// Pastikan pelanggan yang dipilih ikut tampil walau di luar 300 data terbaru
$ids = array_column($pelanggan, 'id_pelanggan');
if ($v['id_pelanggan'] && !in_array($v['id_pelanggan'], $ids, true)) {
    $s = $db->prepare('SELECT id_pelanggan, nama, is_ots FROM pelanggan WHERE id_pelanggan = ?');
    $s->execute([$v['id_pelanggan']]);
    if ($x = $s->fetch()) array_unshift($pelanggan, $x);
}

$judul = 'Transaksi Tiket';
$aktif = 'transaksi';
require __DIR__ . '/../layout/header.php';
?>
<h1>Transaksi Tiket</h1>
<div class="kotak">
    <?php foreach ($galat as $g): ?><div class="pesan pesan-error"><?= e($g) ?></div><?php endforeach; ?>
    <form method="post">
        <?= csrf_field() ?>
        <div class="baris">
            <label>Pelanggan
                <select name="id_pelanggan" required>
                    <option value="">- pilih -</option>
                    <?php foreach ($pelanggan as $p): ?>
                        <option value="<?= e($p['id_pelanggan']) ?>" <?= $p['id_pelanggan'] === $v['id_pelanggan'] ? 'selected' : '' ?>>
                            <?= e($p['id_pelanggan'] . ' - ' . ($p['nama'] ?? '(tanpa nama)') . ($p['is_ots'] ? ' [OTS]' : '')) ?></option>
                    <?php endforeach; ?>
                </select>
                <a class="kecil" href="/pelanggan/tambah.php?kembali=1&ots=1">+ Tambah pelanggan baru</a>
            </label>
            <label>Tanggal kunjungan <input type="date" name="tgl" value="<?= e($v['tgl']) ?>" required></label>
        </div>
        <div class="baris">
            <label>Metode bayar
                <select name="metode_bayar"><?php foreach (['Tunai', 'Transfer', 'Debit'] as $m): ?>
                    <option <?= $m === $v['metode_bayar'] ? 'selected' : '' ?>><?= e($m) ?></option><?php endforeach; ?></select>
            </label>
            <label>Kanal penjualan
                <select name="kanal"><?php foreach (['Loket', 'WhatsApp', 'Tiket.com'] as $k): ?>
                    <option <?= $k === $v['kanal'] ? 'selected' : '' ?>><?= e($k) ?></option><?php endforeach; ?></select>
                <span class="kecil">Tiket.com hanya untuk layanan penginapan.</span>
            </label>
        </div>
        <h2>Layanan</h2>
        <?php for ($i = 0; $i < BARIS; $i++): ?>
        <div class="baris" style="grid-template-columns: 3fr 1fr">
            <label>Layanan <?= $i + 1 ?>
                <select name="layanan[<?= $i ?>]">
                    <option value="">- kosongkan jika tidak dipakai -</option>
                    <?php foreach ($layanan as $l): ?>
                        <option value="<?= e($l['id_layanan']) ?>" <?= $l['id_layanan'] === $v['baris'][$i]['layanan'] ? 'selected' : '' ?>>
                            <?= e($l['nama_layanan'] . ' (' . $l['jenis_layanan'] . ($l['min_pax'] ? ', min ' . $l['min_pax'] . ' orang' : '') . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Jumlah <input type="number" name="jumlah[<?= $i ?>]" min="1" value="<?= e($v['baris'][$i]['jumlah']) ?>"></label>
        </div>
        <?php endfor; ?>
        <p class="kecil redup">Harga otomatis dari tarif yang berlaku pada tanggal kunjungan (Weekday/Weekend). Untuk penginapan, jumlah = jumlah malam.</p>
        <button type="submit">Simpan transaksi</button>
        <a class="tombol biasa" href="/transaksi/index.php">Batal</a>
    </form>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
