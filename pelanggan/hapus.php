<?php
// Hapus pelanggan (POST). Ditolak jika sudah punya transaksi atau reservasi.
require_once __DIR__ . '/../config/fungsi.php';
wajib_tulis('pelanggan');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/pelanggan/index.php');
csrf_cek();

$id = $_POST['id'] ?? '';
$s = $db->prepare('SELECT (SELECT COUNT(*) FROM transaksi WHERE id_pelanggan = :i) + (SELECT COUNT(*) FROM reservasi_penginapan WHERE id_pelanggan = :i)');
$s->execute([':i' => $id]);

if ($s->fetchColumn() > 0) {
    flash('Pelanggan ' . $id . ' tidak bisa dihapus karena sudah punya transaksi atau reservasi.', 'error');
} else {
    try {
        $d = $db->prepare('DELETE FROM pelanggan WHERE id_pelanggan = ?');
        $d->execute([$id]);
        flash($d->rowCount() ? "Pelanggan $id dihapus." : 'Pelanggan tidak ditemukan.', $d->rowCount() ? 'ok' : 'error');
    } catch (PDOException $ex) {
        flash(pesan_db($ex), 'error');
    }
}
redirect('/pelanggan/index.php');
