<?php
// Edit reservasi: data (hanya saat Dipesan) dan status mengikuti alur
// Dipesan -> Dibayar -> Check-in -> Selesai. Dibayar hanya lewat bayar.php.
require_once __DIR__ . '/../config/fungsi.php';
require_once __DIR__ . '/_cek.php';
wajib_tulis('reservasi');

$id = $_GET['id'] ?? '';
$s = $db->prepare('SELECT * FROM reservasi_penginapan WHERE id_reservasi = ?');
$s->execute([$id]);
$asli = $s->fetch();
if (!$asli) { flash('Reservasi tidak ditemukan.', 'error'); redirect('/reservasi/index.php'); }

$status_lama = $asli['status_reservasi'];
$bisa_ubah_data = ($status_lama === 'Dipesan');

// Status berikutnya yang boleh dipilih (Dibayar tidak ada: harus lewat bayar.php)
$alur = [
    'Dipesan'    => ['Dibatalkan'],
    'Dibayar'    => ['Check-in', 'Dibatalkan'],
    'Check-in'   => ['Selesai'],
    'Selesai'    => [], 'Dibatalkan' => [],
];
$pilihan_status = $alur[$status_lama];

$galat = [];
$v = $asli;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $status_baru = $_POST['status'] ?? $status_lama;
    // Data hanya divalidasi/disimpan jika status tidak diubah (membatalkan tidak perlu validasi ulang)
    $ubah_data = $bisa_ubah_data && $status_baru === $status_lama;
    if ($ubah_data) {
        $v = baca_reservasi();
        $galat = validasi_reservasi($v, $id);
    }
    if ($status_baru !== $status_lama && !in_array($status_baru, $pilihan_status, true)) {
        $galat[] = "Status tidak bisa diubah dari $status_lama ke $status_baru." . ($status_baru === 'Dibayar' ? ' Pembayaran dilakukan Finance lewat tombol Bayar.' : '');
    }

    if (!$galat) {
        try {
            $db->beginTransaction();
            if ($ubah_data) {
                $s = $db->prepare('UPDATE reservasi_penginapan SET id_pelanggan = ?, id_layanan = ?, no_unit = ?, tgl_check_in = ?,
                    tgl_check_out = ?, jumlah_tamu = ?, jenis_kendaraan = ?, kanal_pemesanan = ? WHERE id_reservasi = ?');
                $s->execute([$v['id_pelanggan'], $v['id_layanan'], $v['no_unit'], $v['tgl_check_in'], $v['tgl_check_out'],
                    $v['jumlah_tamu'], $v['jenis_kendaraan'], $v['kanal_pemesanan'], $id]);
            }
            if ($status_baru !== $status_lama) {
                $db->prepare('UPDATE reservasi_penginapan SET status_reservasi = ? WHERE id_reservasi = ?')->execute([$status_baru, $id]);
                // Status unit ikut berubah; unit Perawatan tidak disentuh
                $unit_status = null;
                if ($status_baru === 'Check-in') $unit_status = 'Terisi';
                if ($status_lama === 'Check-in' && in_array($status_baru, ['Selesai', 'Dibatalkan'], true)) $unit_status = 'Tersedia';
                if ($unit_status) {
                    $db->prepare("UPDATE unit_penginapan SET status_unit = ? WHERE id_layanan = ? AND no_unit = ? AND status_unit <> 'Perawatan'")
                       ->execute([$unit_status, $asli['id_layanan'], $asli['no_unit']]);
                }
            }
            $db->commit();
            flash("Reservasi $id berhasil diubah.");
            redirect('/reservasi/index.php');
        } catch (PDOException $ex) {
            if ($db->inTransaction()) $db->rollBack();
            $galat[] = pesan_db($ex);
        }
    }
}

$judul = 'Edit Reservasi';
$aktif = 'reservasi';
require __DIR__ . '/../layout/header.php';
?>
<h1>Edit Reservasi <?= e($id) ?> <?= badge($status_lama) ?></h1>
<div class="kotak">
    <?php foreach ($galat as $g): ?><div class="pesan pesan-error"><?= e($g) ?></div><?php endforeach; ?>
    <?php if ($bisa_ubah_data): form_reservasi($v); else: ?>
        <p class="redup">Data reservasi hanya bisa diubah saat status Dipesan.
        <?= $status_lama === 'Dipesan' ? '' : 'Anda masih bisa mengubah status.' ?></p>
        <form method="post"><?= csrf_field() ?>
    <?php endif; ?>
        <?php if ($pilihan_status): ?>
        <label>Ubah status
            <select name="status">
                <option value="<?= e($status_lama) ?>"><?= e($status_lama) ?> (tetap)</option>
                <?php foreach ($pilihan_status as $st): ?><option><?= e($st) ?></option><?php endforeach; ?>
            </select>
        </label>
        <?php endif; ?>
        <?php if ($bisa_ubah_data || $pilihan_status): ?><button type="submit">Simpan</button><?php endif; ?>
        <a class="tombol biasa" href="/reservasi/index.php">Kembali</a>
    </form>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
