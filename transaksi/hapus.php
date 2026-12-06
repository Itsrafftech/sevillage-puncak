<?php
// Hapus transaksi: tiket -> detail -> transaksi dalam satu transaction.
// Transaksi pelunasan reservasi tidak boleh dihapus.
require_once __DIR__ . '/../config/fungsi.php';
wajib_tulis('transaksi');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/transaksi/index.php');
csrf_cek();

$id = $_POST['id'] ?? '';
$s = $db->prepare('SELECT id_reservasi FROM reservasi_penginapan WHERE id_transaksi = ?');
$s->execute([$id]);
$res = $s->fetchColumn();

if ($res) {
    flash("Transaksi $id adalah pelunasan reservasi $res, tidak boleh dihapus.", 'error');
} else {
    try {
        $db->beginTransaction();
        $db->prepare('DELETE FROM tiket WHERE id_transaksi = ?')->execute([$id]);
        $db->prepare('DELETE FROM detail_transaksi WHERE id_transaksi = ?')->execute([$id]);
        $d = $db->prepare('DELETE FROM transaksi WHERE id_transaksi = ?');
        $d->execute([$id]);
        $db->commit();
        if ($d->rowCount()) flash("Transaksi $id dihapus."); else flash('Transaksi tidak ditemukan.', 'error');
    } catch (PDOException $ex) {
        if ($db->inTransaction()) $db->rollBack();
        flash(pesan_db($ex), 'error');
    }
}
redirect('/transaksi/index.php');
