<?php
require_once __DIR__ . '/../config/fungsi.php';
wajib_tulis('pelanggan');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') alihkan('/pelanggan/index.php');
csrf_cek();

$id = $_POST['id'] ?? '';
$s = $db->prepare('SELECT (SELECT COUNT(*) FROM transaksi WHERE id_pelanggan = :i) + (SELECT COUNT(*) FROM reservasi_penginapan WHERE id_pelanggan = :i)');
$s->execute([':i' => $id]);

if ($s->fetchColumn() > 0) {
    simpan_pesan('Pelanggan ' . $id . ' tidak bisa dihapus karena sudah punya transaksi atau reservasi.', 'error');
} else {
    try {
        $d = $db->prepare('DELETE FROM pelanggan WHERE id_pelanggan = ?');
        $d->execute([$id]);
        simpan_pesan($d->rowCount() ? "Pelanggan $id dihapus." : 'Pelanggan tidak ditemukan.', $d->rowCount() ? 'ok' : 'error');
    } catch (PDOException $ex) {
        simpan_pesan(pesan_db($ex), 'error');
    }
}
alihkan('/pelanggan/index.php');
