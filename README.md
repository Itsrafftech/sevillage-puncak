# Sistem Basis Data Taman Wisata Alam Sevillage Puncak

Aplikasi web PHP native sederhana (tanpa framework, tanpa Composer, tanpa library JavaScript) untuk tugas kuliah Basis Data.
Database: PostgreSQL (struktur di `db/01_struktur_dan_data.sql`, tidak diubah oleh aplikasi).

## Masalah → halaman yang menjawab

| Masalah | Halaman | Cara menjawab |
|---|---|---|
| 1. Reservasi penginapan bentrok | `reservasi/tambah.php`, `reservasi/edit.php` | Ketersediaan unit dicek terpusat di database: tanggal beririsan ditolak (kode reservasi yang bentrok ditampilkan), kapasitas dan status unit dicek. |
| 2. Perubahan tarif sulit ditelusuri | `tarif/index.php`, `laporan/index.php` | Riwayat tarif per periode; harga disimpan di `detail_transaksi.harga_satuan` saat transaksi, sehingga laporan per periode akurat. |
| 3. Data pengunjung OTS belum terstruktur | `pelanggan/tambah.php`, `transaksi/tambah.php` | Kasir mencatat pelanggan OTS (flag `is_ots`) lalu transaksinya; laporan menghitung pengunjung per wahana. |

## CRUD per halaman

| Halaman | C | R | U | D |
|---|---|---|---|---|
| pelanggan | tambah.php | index.php | edit.php | hapus.php |
| reservasi | tambah.php | index.php | edit.php (data + status) | hapus.php |
| reservasi pembayaran | bayar.php (buat transaksi + detail) | - | bayar.php (status Dibayar) | - |
| transaksi | tambah.php | index.php, detail.php | - | hapus.php |
| tarif | - | index.php | - | - |
| laporan | - | index.php | - | - |

## Peta folder

```
config/koneksi.php   koneksi PDO pgsql (env DB_URL)
config/fungsi.php    fungsi kecil, akun demo, login cookie HMAC, CSRF, flash, ID baru, aturan tarif
layout/              header (navbar sesuai peran) dan footer
pelanggan/ reservasi/ transaksi/ tarif/ laporan/   satu folder per data, satu file per aksi
  (file berawalan _ hanya disertakan oleh file lain: _form.php, _baca.php, _cek.php)
assets/style.css     satu file CSS
api/index.php        router untuk Vercel / php -S
vercel.json          konfigurasi deploy
```

## Akun demo (password `demo1234`)

| Akun | Peran | Menu |
|---|---|---|
| K-008 | Front Office | pelanggan, reservasi |
| K-007 | Ticketing | pelanggan, transaksi |
| K-009 | Finance | lihat reservasi + bayar, lihat transaksi, tarif, laporan |
| K-002 | Manajer | lihat semua, tarif, laporan (tanpa ubah data) |

Nama diambil dari tabel `karyawan`. Login memakai cookie bertanda tangan HMAC-SHA256 (env `APP_KEY`), bukan `$_SESSION`.

## Menjalankan lokal

1. Buat database `sevillage` di PostgreSQL lokal (Laragon).
2. Import `db/01_struktur_dan_data.sql`, lalu `db/03_hak_akses.sql`.
3. Aktifkan ekstensi `pdo_pgsql` di PHP.
4. Taruh folder ini di `C:\laragon\www\` lalu buka `http://localhost/login.php`, **atau** jalankan:
   ```
   php -S localhost:8000 api/index.php
   ```
   lalu buka `http://localhost:8000`.
5. Tanpa env `DB_URL`, aplikasi memakai `localhost:5432`, database `sevillage`, user `postgres` (tanpa password; ubah di `config/koneksi.php` bila perlu).

## Deploy ke Vercel

1. Import repo ke Vercel, **Framework Preset: Other**.
2. Isi Environment Variables: `DB_URL` (`postgresql://user:pass@host/db?sslmode=require`) dan `APP_KEY` (string acak panjang).
3. Deploy. Runtime: `vercel-php@0.9.0` (mendukung `pdo_pgsql`).
