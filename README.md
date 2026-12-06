# Sevillage Puncak

Aplikasi web CRUD sederhana untuk Taman Wisata Alam Sevillage Puncak (glamping, tiket wisata, paket rombongan).
Tugas Fase 4 mata kuliah KOM220F Basis Data, IPB University, paralel P3.

Dibuat dengan **PHP native** (tanpa framework, tanpa Composer) dan **PostgreSQL**.

Kelompok:
- Muhammad Rafi Al Arifi
- Azalia Candra Wijaya
- Arinie Putri Utami Agustina

---

## Fitur

| Modul | Fungsi |
|---|---|
| Pelanggan | Tambah, lihat, ubah, hapus data pelanggan (termasuk pengunjung OTS) |
| Reservasi | Pesan glamping, cek bentrok tanggal, ubah status, pembayaran |
| Transaksi | Catat tiket, paket, dan pelunasan, lengkap dengan rincian |
| Tarif | Daftar tarif Weekday dan Weekend |
| Laporan | Pendapatan per periode dan per jenis layanan |

Aturan bisnis yang dijaga aplikasi: reservasi tidak boleh bentrok, kapasitas unit dicek, unit Perawatan ditolak, tarif Weekend otomatis untuk Sabtu dan Minggu, paket rombongan minimal 20 orang, Tiket.com hanya untuk penginapan.

---

## Cara menjalankan di komputer sendiri

### 1. Siapkan dulu

Kamu butuh dua hal:

1. **PHP 8.1 atau lebih baru** dengan ekstensi `pdo_pgsql` aktif.
   Cara paling mudah di Windows: pasang [Laragon](https://laragon.org/download/) (versi Full), lalu PHP sudah termasuk.
2. **PostgreSQL 14 atau lebih baru** beserta pgAdmin.
   Unduh di https://www.postgresql.org/download/windows/ lalu pasang. Catat password untuk user `postgres`.

Cek PHP sudah siap. Buka terminal (di Laragon: tombol **Terminal**), ketik:

```
php -v
php -m
```

Pada daftar `php -m` harus ada `pdo_pgsql` dan `pgsql`. Kalau belum ada, di Laragon klik kanan > **PHP** > **Extensions** lalu centang `pdo_pgsql` dan `pgsql`.

### 2. Unduh source code

1. Buka halaman repo: https://github.com/Itsrafftech/sevillage-puncak
2. Klik tombol hijau **Code**.
3. Pilih **Download ZIP**.
4. Ekstrak file ZIP-nya (klik kanan > **Extract All**) ke folder yang mudah dijangkau, misalnya `C:\sevillage-puncak`.
5. Pastikan di dalam folder itu ada `index.php`, folder `db`, `pelanggan`, `reservasi`, dan seterusnya. Kalau setelah ekstrak ternyata ada folder di dalam folder (misalnya `sevillage-puncak-main\sevillage-puncak-main`), pakai folder yang paling dalam.

Kalau kamu pakai Git, cara lainnya:

```
git clone https://github.com/Itsrafftech/sevillage-puncak.git
```

### 3. Buat database dan impor data

Pakai pgAdmin:

1. Buka pgAdmin, masuk dengan password `postgres` tadi.
2. Klik kanan **Databases** > **Create** > **Database...**
3. Isi nama database: `sevillage`, lalu **Save**.
4. Klik kanan database `sevillage` > **Query Tool**.
5. Klik ikon **Open File** (gambar map), pilih `db/01_struktur_dan_data.sql`, lalu tekan **F5** untuk menjalankan. Tunggu sampai muncul pesan sukses. File ini membuat 18 tabel, trigger, view, dan data awal.
6. Buka lagi file `db/03_hak_akses.sql` dengan cara yang sama, lalu tekan **F5**. File ini membuat peran dan hak akses tiap bagian.

Urutannya wajib: **01 dulu, baru 03**.

Cek hasilnya dengan query ini, jumlah baris pelanggan harus lebih dari 800:

```sql
SELECT COUNT(*) FROM pelanggan;
```

### 4. Jalankan aplikasi

Buka terminal (CMD, bukan PowerShell), masuk ke folder proyek, lalu ketik **satu per satu**:

```
cd C:\sevillage-puncak
set "DB_URL=postgresql://postgres:PASSWORD_KAMU@localhost:5432/sevillage?sslmode=disable"
set "APP_KEY=isi-dengan-teks-acak-minimal-32-karakter"
php -S localhost:8000 api/index.php
```

Penjelasan:
- Ganti `PASSWORD_KAMU` dengan password PostgreSQL kamu.
- `?sslmode=disable` wajib untuk PostgreSQL lokal.
- `APP_KEY` bebas diisi teks acak, dipakai untuk menandatangani cookie login.
- Biarkan jendela terminal tetap terbuka selama aplikasi dipakai. Untuk berhenti, tekan `Ctrl + C`.

Kalau memakai PowerShell, tulis perintah `set` seperti ini:

```
$env:DB_URL = "postgresql://postgres:PASSWORD_KAMU@localhost:5432/sevillage?sslmode=disable"
$env:APP_KEY = "isi-dengan-teks-acak-minimal-32-karakter"
```

### 5. Buka di browser

Buka http://localhost:8000 lalu masuk dengan salah satu akun berikut. Password semuanya `demo1234`.

| Kode | Peran | Yang bisa dilakukan |
|---|---|---|
| K-008 | Front Office | Kelola pelanggan dan reservasi |
| K-007 | Ticketing | Kelola pelanggan dan transaksi |
| K-009 | Finance | Lihat reservasi dan catat pembayaran, lihat transaksi, tarif, laporan |
| K-002 | Manajer | Hanya melihat semua data, tarif, dan laporan |

---

## Contoh alur uji cepat

1. Masuk sebagai **K-008**, buka **Reservasi** > **Tambah**. Pilih unit dan tanggal, simpan.
2. Tambah reservasi lain di unit dan tanggal yang tumpang tindih. Aplikasi harus menolak karena bentrok.
3. Masuk sebagai **K-009**, buka reservasi tadi lalu **Bayar**. Status berubah menjadi Dibayar.
4. Masuk sebagai **K-007**, buka **Transaksi** > **Tambah**, catat tiket wisata untuk pengunjung baru (OTS).
5. Masuk sebagai **K-002**, buka **Laporan**, pilih rentang tanggal, lalu lihat pendapatan per periode.

---

## Jika muncul masalah

| Pesan atau gejala | Penyebab dan solusi |
|---|---|
| `Tidak bisa terhubung ke database` | `DB_URL` salah atau belum diisi. Cek password, nama database `sevillage`, dan pastikan layanan PostgreSQL berjalan. Untuk lokal, jangan lupa `?sslmode=disable`. |
| `could not find driver` | Ekstensi `pdo_pgsql` belum aktif. Lihat langkah 1. |
| `php` tidak dikenali | Buka terminal dari Laragon, atau tambahkan folder PHP ke PATH. |
| Halaman tidak berubah setelah perbaikan | Tekan `Ctrl + F5`. |
| Port 8000 sudah dipakai | Ganti ke `php -S localhost:8080 api/index.php` lalu buka `http://localhost:8080`. |
| Setelah `set DB_URL` muncul error aneh | Pastikan tanda kutip di sekitar nilai ada, dan jalankan tiap perintah satu per satu. |

---

## Struktur folder

```
config/      koneksi database dan fungsi bantu (CSRF, login, escape)
layout/      header dan footer yang dipakai semua halaman
pelanggan/   CRUD pelanggan
reservasi/   CRUD reservasi, pembayaran, pengecekan bentrok
transaksi/   transaksi, rincian, pelunasan
tarif/       daftar tarif
laporan/     laporan pendapatan
assets/      style.css
db/          01_struktur_dan_data.sql dan 03_hak_akses.sql
api/         pintu masuk (router) untuk server dan deploy
```

---

## Opsional: memakai database online (Neon)

Kalau tidak mau memasang PostgreSQL, buat database gratis di https://neon.tech, impor `db/01_struktur_dan_data.sql` dan `db/03_hak_akses.sql` lewat SQL Editor Neon, lalu isi `DB_URL` dengan connection string dari Neon (tanpa `channel_binding=require`):

```
set "DB_URL=postgresql://USER:PASSWORD@HOST/NAMA_DB?sslmode=require"
```

Langkah lainnya sama seperti di atas.
