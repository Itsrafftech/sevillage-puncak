<?php
// Form pelanggan dipakai bersama oleh tambah.php dan edit.php. Variabel: $v (nilai isian).
?>
<form method="post">
    <?= csrf_field() ?>
    <div class="baris">
        <label>Nama
            <input type="text" name="nama" maxlength="100" value="<?= e($v['nama']) ?>">
        </label>
        <label>No. telepon
            <input type="text" name="no_telepon" maxlength="15" value="<?= e($v['no_telepon']) ?>">
        </label>
    </div>
    <p>
        <label class="cek"><input type="checkbox" name="is_ots" value="1" <?= $v['is_ots'] ? 'checked' : '' ?>> Pengunjung OTS (On The Spot)</label>
        <label class="cek"><input type="checkbox" name="is_tamu_penginapan" value="1" <?= $v['is_tamu_penginapan'] ? 'checked' : '' ?>> Tamu penginapan</label>
        <label class="cek"><input type="checkbox" name="is_grup" value="1" <?= $v['is_grup'] ? 'checked' : '' ?>> Rombongan</label>
    </p>
    <div class="baris">
        <label>Nama rombongan (wajib jika rombongan)
            <input type="text" name="nama_rombongan" maxlength="100" value="<?= e($v['nama_rombongan']) ?>">
        </label>
        <label>Alamat
            <input type="text" name="alamat" maxlength="150" value="<?= e($v['alamat']) ?>">
        </label>
    </div>
    <button type="submit">Simpan</button>
    <a class="tombol biasa" href="/pelanggan/index.php">Batal</a>
</form>
