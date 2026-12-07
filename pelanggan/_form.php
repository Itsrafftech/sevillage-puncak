<form method="post">
    <?= csrf_field() ?>
    <fieldset>
        <legend>Jenis pelanggan <span class="wajib">*</span></legend>
        <label class="cek"><input type="checkbox" name="is_ots" value="1" <?= $v['is_ots'] ? 'checked' : '' ?>> Pengunjung OTS (On The Spot)</label>
        <label class="cek"><input type="checkbox" name="is_tamu_penginapan" value="1" <?= $v['is_tamu_penginapan'] ? 'checked' : '' ?>> Tamu penginapan</label>
        <label class="cek"><input type="checkbox" name="is_grup" value="1" <?= $v['is_grup'] ? 'checked' : '' ?>> Rombongan</label>
    </fieldset>
    <div class="baris">
        <label>Nama <span class="wajib">*</span>
            <input type="text" name="nama" maxlength="100" value="<?= e($v['nama']) ?>">
            <span class="bantuan">Boleh kosong untuk pengunjung OTS.</span>
        </label>
        <label>No. telepon
            <input type="text" name="no_telepon" maxlength="15" value="<?= e($v['no_telepon']) ?>">
            <span class="bantuan">Wajib untuk tamu penginapan.</span>
        </label>
    </div>
    <div class="baris">
        <label>Nama rombongan
            <input type="text" name="nama_rombongan" maxlength="100" value="<?= e($v['nama_rombongan']) ?>">
            <span class="bantuan">Wajib untuk rombongan.</span>
        </label>
        <label>Alamat
            <input type="text" name="alamat" maxlength="150" value="<?= e($v['alamat']) ?>">
        </label>
    </div>
    <div class="aksi-form">
        <button class="tombol tombol-utama" type="submit">Simpan</button>
        <a class="tombol tombol-garis" href="/pelanggan/index.php">Batal</a>
    </div>
</form>
