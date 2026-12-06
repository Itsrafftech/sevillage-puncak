-- Membuat role
CREATE ROLE role_ticketing;
CREATE ROLE role_finance;

-- Petugas ticketing: melihat layanan dan tarif, mencatat transaksi di loket
GRANT SELECT ON layanan, tarif, tiket_masuk, wahana, paket TO role_ticketing;
GRANT SELECT, INSERT, UPDATE ON pelanggan, transaksi, detail_transaksi, tiket
    TO role_ticketing;

-- Transaksi yang sudah tercatat tidak boleh diubah oleh petugas ticketing
REVOKE UPDATE ON transaksi, detail_transaksi FROM role_ticketing;

-- Bagian finance: hanya membaca data untuk laporan pendapatan
GRANT SELECT ON transaksi, detail_transaksi, tiket, layanan, v_transaksi
    TO role_finance;

-- Cek hak akses yang sudah diberikan
SELECT grantee, table_name, privilege_type
FROM information_schema.role_table_grants
WHERE grantee IN ('role_ticketing', 'role_finance')
ORDER BY grantee, table_name, privilege_type;
