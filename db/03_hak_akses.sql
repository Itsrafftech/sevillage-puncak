CREATE ROLE role_ticketing;
CREATE ROLE role_finance;

GRANT SELECT ON layanan, tarif, tiket_masuk, wahana, paket TO role_ticketing;
GRANT SELECT, INSERT, UPDATE ON pelanggan, transaksi, detail_transaksi, tiket
    TO role_ticketing;

REVOKE UPDATE ON transaksi, detail_transaksi FROM role_ticketing;

GRANT SELECT ON transaksi, detail_transaksi, tiket, layanan, v_transaksi
    TO role_finance;

SELECT grantee, table_name, privilege_type
FROM information_schema.role_table_grants
WHERE grantee IN ('role_ticketing', 'role_finance')
ORDER BY grantee, table_name, privilege_type;
