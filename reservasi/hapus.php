<?php
// Hapus reservasi (POST + konfirmasi di browser). Hanya status Dipesan atau Dibatalkan.
require_once __DIR__ . '/../config/fungsi.php';
wajib_tulis('reservasi');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/reservasi/index.php');
csrf_cek();

$id = $_POST['id'] ?? '';
try {
    $d = $db->prepare("DELETE FROM reservasi_penginapan WHERE id_reservasi = ? AND status_reservasi IN ('Dipesan','Dibatalkan')");
    $d->execute([$id]);
    if ($d->rowCount()) flash("Reservasi $id dihapus.");
    else flash('Reservasi tidak bisa dihapus. Hanya status Dipesan atau Dibatalkan yang boleh dihapus.', 'error');
} catch (PDOException $ex) {
    flash(pesan_db($ex), 'error');
}
redirect('/reservasi/index.php');
