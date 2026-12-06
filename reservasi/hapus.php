<?php
require_once __DIR__ . '/../config/fungsi.php';
wajib_tulis('reservasi');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') alihkan('/reservasi/index.php');
csrf_cek();

$id = $_POST['id'] ?? '';
try {
    $d = $db->prepare("DELETE FROM reservasi_penginapan WHERE id_reservasi = ? AND status_reservasi IN ('Dipesan','Dibatalkan')");
    $d->execute([$id]);
    if ($d->rowCount()) simpan_pesan("Reservasi $id dihapus.");
    else simpan_pesan('Reservasi tidak bisa dihapus. Hanya status Dipesan atau Dibatalkan yang boleh dihapus.', 'error');
} catch (PDOException $ex) {
    simpan_pesan(pesan_db($ex), 'error');
}
alihkan('/reservasi/index.php');
