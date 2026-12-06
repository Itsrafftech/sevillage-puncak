<?php
// Fungsi bersama tambah.php dan edit.php: baca form, validasi, daftar pilihan.

// Baca isian form. Unit dikirim sebagai "L-031|3" (id_layanan|no_unit).
function baca_reservasi() {
    [$layanan, $no] = array_pad(explode('|', $_POST['unit'] ?? ''), 2, '');
    return [
        'id_pelanggan' => $_POST['id_pelanggan'] ?? '',
        'id_layanan' => $layanan, 'no_unit' => (int)$no,
        'tgl_check_in' => $_POST['tgl_check_in'] ?? '', 'tgl_check_out' => $_POST['tgl_check_out'] ?? '',
        'jumlah_tamu' => (int)($_POST['jumlah_tamu'] ?? 0),
        'jenis_kendaraan' => trim($_POST['jenis_kendaraan'] ?? '') ?: null,
        'kanal_pemesanan' => $_POST['kanal_pemesanan'] ?? 'Loket',
    ];
}

// Validasi aturan bisnis. $id_sendiri = id reservasi yang sedang diedit (diabaikan saat cek bentrok).
function validasi_reservasi($v, $id_sendiri = '') {
    global $db;
    $galat = [];

    if (!tanggal_valid($v['tgl_check_in']) || !tanggal_valid($v['tgl_check_out'])) {
        return ['Tanggal check-in dan check-out wajib diisi dengan benar.'];
    }
    if ($v['tgl_check_out'] <= $v['tgl_check_in']) $galat[] = 'Tanggal check-out harus setelah check-in.';
    if ($v['tgl_check_in'] < date('Y-m-d')) $galat[] = 'Tanggal check-in tidak boleh sebelum hari ini.';
    if (!in_array($v['kanal_pemesanan'], ['Loket', 'WhatsApp', 'Tiket.com'], true)) $galat[] = 'Kanal pemesanan tidak valid.';

    // Pelanggan harus tamu penginapan
    $s = $db->prepare('SELECT is_tamu_penginapan FROM pelanggan WHERE id_pelanggan = ?');
    $s->execute([$v['id_pelanggan']]);
    $tamu = $s->fetchColumn();
    if ($tamu === false) $galat[] = 'Pelanggan belum dipilih.';
    elseif (!$tamu) $galat[] = 'Pelanggan ini bukan tamu penginapan. Ubah datanya dulu di menu Pelanggan.';

    // Unit: ada, tidak Perawatan, kapasitas cukup
    $s = $db->prepare('SELECT u.status_unit, t.kapasitas FROM unit_penginapan u
        JOIN tipe_penginapan t ON t.id_layanan = u.id_layanan WHERE u.id_layanan = ? AND u.no_unit = ?');
    $s->execute([$v['id_layanan'], $v['no_unit']]);
    $unit = $s->fetch();
    if (!$unit) {
        $galat[] = 'Unit belum dipilih.';
    } else {
        if ($unit['status_unit'] === 'Perawatan') $galat[] = 'Unit sedang dalam perawatan dan tidak bisa dipesan.';
        if ($v['jumlah_tamu'] < 1) $galat[] = 'Jumlah tamu minimal 1.';
        elseif ($v['jumlah_tamu'] > $unit['kapasitas']) $galat[] = 'Jumlah tamu (' . $v['jumlah_tamu'] . ') melebihi kapasitas unit (' . $unit['kapasitas'] . ' orang).';

        // Bentrok: tanggal check-out dianggap sudah bebas, jadi pakai < dan >
        if (!$galat) {
            $s = $db->prepare("SELECT id_reservasi FROM reservasi_penginapan
                WHERE id_layanan = ? AND no_unit = ? AND id_reservasi <> ?
                  AND status_reservasi IN ('Dipesan','Dibayar','Check-in')
                  AND tgl_check_in < ? AND ? < tgl_check_out ORDER BY id_reservasi");
            $s->execute([$v['id_layanan'], $v['no_unit'], $id_sendiri, $v['tgl_check_out'], $v['tgl_check_in']]);
            $bentrok = $s->fetchAll(PDO::FETCH_COLUMN);
            if ($bentrok) $galat[] = 'Tanggal bentrok dengan reservasi ' . implode(', ', $bentrok) . ' pada unit yang sama.';
        }
    }
    return $galat;
}

// Daftar unit untuk dropdown
function daftar_unit() {
    global $db;
    return $db->query("SELECT u.id_layanan, u.no_unit, u.status_unit, l.nama_layanan, t.kapasitas
        FROM unit_penginapan u JOIN layanan l ON l.id_layanan = u.id_layanan
        JOIN tipe_penginapan t ON t.id_layanan = u.id_layanan ORDER BY u.id_layanan, u.no_unit")->fetchAll();
}
function daftar_tamu() {
    global $db;
    return $db->query('SELECT id_pelanggan, nama, no_telepon FROM pelanggan WHERE is_tamu_penginapan ORDER BY nama')->fetchAll();
}

// Form isian (dipakai tambah & edit)
function form_reservasi($v) {
    $unit_dipilih = $v['id_layanan'] . '|' . $v['no_unit'];
    ?>
    <form method="post">
        <?= csrf_field() ?>
        <div class="baris">
            <label>Pelanggan (tamu penginapan)
                <select name="id_pelanggan" required>
                    <option value="">- pilih -</option>
                    <?php foreach (daftar_tamu() as $p): ?>
                        <option value="<?= e($p['id_pelanggan']) ?>" <?= $p['id_pelanggan'] === $v['id_pelanggan'] ? 'selected' : '' ?>>
                            <?= e($p['id_pelanggan'] . ' - ' . $p['nama'] . ' (' . $p['no_telepon'] . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Unit
                <select name="unit" required>
                    <option value="">- pilih -</option>
                    <?php foreach (daftar_unit() as $u): $nilai = $u['id_layanan'] . '|' . $u['no_unit']; ?>
                        <option value="<?= e($nilai) ?>" <?= $nilai === $unit_dipilih ? 'selected' : '' ?>>
                            <?= e($u['nama_layanan'] . ' no. ' . $u['no_unit'] . ' (kapasitas ' . $u['kapasitas'] . ', ' . $u['status_unit'] . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <div class="baris">
            <label>Check-in <input type="date" name="tgl_check_in" value="<?= e($v['tgl_check_in']) ?>" required></label>
            <label>Check-out <input type="date" name="tgl_check_out" value="<?= e($v['tgl_check_out']) ?>" required></label>
            <label>Jumlah tamu <input type="number" name="jumlah_tamu" min="1" value="<?= e($v['jumlah_tamu']) ?>" required></label>
        </div>
        <div class="baris">
            <label>Kanal pemesanan
                <select name="kanal_pemesanan">
                    <?php foreach (['Loket', 'WhatsApp', 'Tiket.com'] as $k): ?>
                        <option <?= $k === $v['kanal_pemesanan'] ? 'selected' : '' ?>><?= e($k) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Jenis kendaraan (opsional) <input type="text" name="jenis_kendaraan" maxlength="20" value="<?= e($v['jenis_kendaraan']) ?>"></label>
        </div>
        <?php
}
