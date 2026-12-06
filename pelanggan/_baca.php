<?php
function baca_pelanggan() {
    $teks = fn($k) => trim($_POST[$k] ?? '') === '' ? null : trim($_POST[$k]);
    $v = [
        'nama' => $teks('nama'), 'no_telepon' => $teks('no_telepon'),
        'is_ots' => isset($_POST['is_ots']), 'is_tamu_penginapan' => isset($_POST['is_tamu_penginapan']),
        'is_grup' => isset($_POST['is_grup']),
        'nama_rombongan' => $teks('nama_rombongan'), 'alamat' => $teks('alamat'),
    ];
    $galat = [];
    if (!$v['is_ots'] && !$v['is_tamu_penginapan'] && !$v['is_grup']) $galat[] = 'Pilih minimal satu jenis pelanggan (OTS, tamu penginapan, atau rombongan).';
    if (!$v['is_ots'] && $v['nama'] === null) $galat[] = 'Nama wajib diisi, kecuali pengunjung OTS.';
    if ($v['is_grup'] && $v['nama_rombongan'] === null) $galat[] = 'Nama rombongan wajib diisi untuk rombongan.';
    if ($v['is_tamu_penginapan'] && $v['no_telepon'] === null) $galat[] = 'No. telepon wajib diisi untuk tamu penginapan.';
    if ($v['no_telepon'] !== null && !preg_match('/^[0-9+][0-9 -]{5,14}$/', $v['no_telepon'])) $galat[] = 'No. telepon hanya boleh angka (6-15 karakter).';
    if (mb_strlen((string)$v['nama']) > 100 || mb_strlen((string)$v['nama_rombongan']) > 100) $galat[] = 'Nama dan nama rombongan maksimal 100 karakter.';
    if (mb_strlen((string)$v['alamat']) > 150) $galat[] = 'Alamat maksimal 150 karakter.';
    return [$v, $galat];
}
