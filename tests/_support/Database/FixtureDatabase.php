<?php

namespace Tests\Support\Database;

use CodeIgniter\Database\BaseConnection;

/**
 * Rebuilds the sanitised test database before each DB-backed test.
 *
 * The test connection is SQLite `:memory:`, so every test starts from this
 * known baseline and never touches the development/production database.
 */
final class FixtureDatabase
{
    public const VA = '1234567890123456';
    public const ANGGOTA_ID = 100;
    public const TITPAR_ID = 10;
    public const TITPARGRUP_ID = 20;
    public const VA_OWNER_ID = 30;
    public const POTENSI_BULANAN = 2800000;
    public const API_TOKEN = 'fixture-token-0123456789abcdef';

    public static function reset(BaseConnection $db): void
    {
        $schema = (string) file_get_contents(TESTPATH . '_support/Database/schema.sqlite.sql');
        $schema = str_replace('{prefix}', $db->getPrefix(), $schema);

        // Koneksi SQLite test dapat dipakai ulang antar-test; drop dulu agar
        // reset selalu menghasilkan baseline yang sama.
        if (preg_match_all('/CREATE TABLE\s+(?:IF NOT EXISTS\s+)?([A-Za-z0-9_]+)/i', $schema, $tables)) {
            foreach (array_unique($tables[1]) as $table) {
                $db->query('DROP TABLE IF EXISTS ' . $table);
            }
        }

        foreach (explode(';', $schema) as $statement) {
            $statement = trim($statement);
            if ($statement === '') {
                continue;
            }
            $db->query($statement);
        }

        self::seed($db);
    }

    private static function seed(BaseConnection $db): void
    {
        $db->table('users')->insertBatch([
            ['user_id' => 1, 'username' => 'admin0', 'password' => 'x', 'nama' => 'Super Admin', 'role' => 0],
            ['user_id' => 2, 'username' => 'admin1', 'password' => 'x', 'nama' => 'Admin Satu', 'role' => 1],
            ['user_id' => 3, 'username' => 'admin2', 'password' => 'x', 'nama' => 'Admin Dua', 'role' => 2],
            ['user_id' => 4, 'username' => 'pengawas', 'password' => 'x', 'nama' => 'Pengawas', 'role' => 4],
        ]);

        $db->table('api_tokens')->insert([
            'user_id' => self::ANGGOTA_ID,
            'token' => self::API_TOKEN,
            'created_at' => '2025-01-01 08:00:00',
        ]);

        $db->table('legal_documents')->insertBatch([
            [
                'legal_id' => 1,
                'document_type' => 'privacy',
                'title' => 'Kebijakan Privasi Fixture',
                'content' => 'Isi kebijakan privasi fixture.',
                'effective_date' => '2025-01-01',
                'is_active' => 1,
                'created_at' => '2025-01-01 08:00:00',
                'updated_at' => '2025-01-01 08:00:00',
            ],
            [
                'legal_id' => 2,
                'document_type' => 'terms',
                'title' => 'Ketentuan Layanan Fixture',
                'content' => 'Isi ketentuan layanan fixture.',
                'effective_date' => '2025-01-01',
                'is_active' => 1,
                'created_at' => '2025-01-01 08:00:00',
                'updated_at' => '2025-01-01 08:00:00',
            ],
        ]);

        $db->table('app_version')->insert([
            'id' => 1,
            'latest_version' => '2.0.0',
            'latest_version_code' => 17,
            'minimum_version_code' => 10,
            'store_url' => 'https://play.google.com/store/apps/details?id=com.dishubkotabogor.sispargo',
            'message' => 'SISPARGO versi terbaru tersedia. Perbarui aplikasi untuk mendapatkan fitur dan perbaikan terbaru.',
            'updated_by' => 1,
            'created_at' => '2026-12-15 08:00:00',
            'updated_at' => '2026-12-15 08:00:00',
        ]);

        $db->table('kelurahan')->insert([
            'id' => '3271011001',
            'kecamatan_id' => '327101',
            'kecamatan_nama' => 'Bogor Tengah',
            'kelurahan_nama' => 'Pabaton',
            'kabupaten_kota' => 'Kota Bogor',
            'provinsi' => 'Jawa Barat',
        ]);

        $db->table('retritype')->insertBatch([
            ['retritype_id' => 1, 'retrytipe_nama' => 'TJU'],
            ['retritype_id' => 2, 'retrytipe_nama' => 'TKP'],
        ]);

        $db->table('dishub_anggota')->insert([
            'anggota_id' => self::ANGGOTA_ID,
            'password' => 'x',
            'anggota_noreg' => 'REG-000100',
            'anggota_newnoreg' => '000100',
            'anggota_nama' => 'Anggota Fixture',
            'anggota_noktp' => '3201010101010001',
            'anggota_alamat' => 'Jl. Fixture No. 1',
            'anggota_tgllhr' => '1990-01-01',
            'anggota_tmplhr' => 'Bogor',
            'anggota_jnsklm' => 'L',
            'anggota_peker' => 'Jukir',
            'anggota_pente' => 'SMA',
            'anggota_nohp' => '081200000001',
            'anggota_klrhnid' => '3271011001',
            'anggota_staagamaid' => 1,
            'anggota_status' => 3,
            'anggota_cid' => 1,
            'anggota_cdate' => '2025-01-01 08:00:00',
            'created_at' => '2025-01-01 08:00:00',
            'updated_at' => '2025-01-01 08:00:00',
        ]);

        $db->table('dishub_titpar')->insert([
            'titpar_id' => self::TITPAR_ID,
            'titpar_noreg' => 'TP-0001',
            'titpar_newnoreg' => '0001',
            'titpar_namatempat' => 'Titipan Fixture',
            'titpar_lokasi' => 'Jl. Fixture No. 2',
            'titpar_klrhnid' => '3271011001',
            'titpar_retritypeid' => 1,
            'titpar_status' => 3,
        ]);

        $db->table('dishub_titpargrup')->insert([
            'titpargrup_id' => self::TITPARGRUP_ID,
            'titpargrup_titparid' => self::TITPAR_ID,
            'titpargrup_anggotaid' => self::ANGGOTA_ID,
            'titpargrup_masaberlakustart' => '2025-01-01',
            'titpargrup_masaberlakuend' => null,
            'titpargrup_status' => 3,
        ]);

        $db->table('va_owner')->insert([
            'va_owner_id' => self::VA_OWNER_ID,
            'va_owner_anggotaid' => (string) self::ANGGOTA_ID,
            'va_owner_titparid' => (string) self::TITPAR_ID,
            'va_owner_titpargrupid' => (string) self::TITPARGRUP_ID,
            'va_owner_va' => self::VA,
            'va_owner_nama' => 'Anggota Fixture',
            'va_owner_hp' => '081200000001',
            'va_owner_email' => 'fixture@example.test',
            'va_owner_expired' => '2027-12-31',
            'deleted_at' => null,
        ]);

        $db->table('potensi')->insert([
            'potensi_id' => 40,
            'potensi_va' => self::VA,
            'senin' => 0,
            'selasa' => 0,
            'rabu' => 0,
            'kamis' => 0,
            'jumat' => 0,
            'sabtu' => 0,
            'minggu' => 0,
            'mingguan' => 0,
            'bulanan' => self::POTENSI_BULANAN,
            'tahunan' => self::POTENSI_BULANAN * 12,
            'srp' => 0,
        ]);

        $db->table('potensi_riwayat')->insert([
            'potensi_riwayat_id' => 50,
            'potensi_va' => self::VA,
            'berlaku_mulai' => '2025-01-01',
            'berlaku_sampai' => null,
            'senin' => 0,
            'selasa' => 0,
            'rabu' => 0,
            'kamis' => 0,
            'jumat' => 0,
            'sabtu' => 0,
            'minggu' => 0,
            'mingguan' => 0,
            'bulanan' => self::POTENSI_BULANAN,
            'tahunan' => self::POTENSI_BULANAN * 12,
            'created_at' => '2025-01-01 08:00:00',
        ]);

        $db->table('transaksi')->insertBatch([
            [
                'transaksi_va' => self::VA,
                'transaksi_nominal' => 1000000,
                'jenis' => 'setoran',
                'transaksi_tanggal' => '2025-03-15 10:00:00',
                'latestTransactionStatus' => '00',
                'transactionStatusDesc' => 'Success',
                'coreReferenceNo' => 'TRX-2025-03',
            ],
            [
                'transaksi_va' => self::VA,
                'transaksi_nominal' => 500000,
                'jenis' => 'setoran',
                'transaksi_tanggal' => '2025-04-10 11:00:00',
                'latestTransactionStatus' => '00',
                'transactionStatusDesc' => 'Success',
                'coreReferenceNo' => 'TRX-2025-04',
            ],
            [
                'transaksi_va' => self::VA,
                'transaksi_nominal' => 999000,
                'jenis' => 'setoran',
                'transaksi_tanggal' => '2024-12-31 09:00:00',
                'latestTransactionStatus' => '00',
                'transactionStatusDesc' => 'Success',
                'coreReferenceNo' => 'TRX-2024-12',
            ],
        ]);

        $db->table('kendala')->insertBatch([
            [
                'kendala_id' => 1,
                'kendala_va' => self::VA,
                'kendala_alasan' => 'Hujan deras',
                'approval' => 1,
                'kategori' => 2,
                'created_at' => '2025-03-20 10:00:00',
                'deleted_at' => null,
            ],
            [
                'kendala_id' => 2,
                'kendala_va' => self::VA,
                'kendala_alasan' => 'Menunggu verifikasi',
                'approval' => 0,
                'kategori' => 1,
                'created_at' => '2025-04-10 09:00:00',
                'deleted_at' => null,
            ],
            [
                'kendala_id' => 3,
                'kendala_va' => self::VA,
                'kendala_alasan' => 'Kendala tahun lalu',
                'approval' => 1,
                'kategori' => 1,
                'created_at' => '2024-06-15 08:00:00',
                'deleted_at' => null,
            ],
            [
                'kendala_id' => 4,
                'kendala_va' => self::VA,
                'kendala_alasan' => 'Sudah dihapus',
                'approval' => 1,
                'kategori' => 1,
                'created_at' => '2025-03-20 10:00:00',
                'deleted_at' => '2025-03-21 10:00:00',
            ],
        ]);
    }
}
