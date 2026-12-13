<?php

namespace Tests\Feature;

use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\DatabaseTestCase;

/**
 * DB-backed characterization for public registration applications.
 *
 * Covers the idempotent store, duplicate NIK guard, revision flow and the
 * admin approval that links a new member account.
 */
final class PendaftaranDbTest extends DatabaseTestCase
{
    use FeatureTestTrait;

    private const NIK = '3201010101010002';
    private const STORE_PATH = 'api/pendaftaran-anggota';
    private const REVISE_PATH = 'api/pendaftaran-anggota/perbaikan';
    private const APPROVE_PATH = 'admin/pendaftaran-anggota/approve/';

    public function testStorePersistsApplicationAndHistory(): void
    {
        $result = $this->post(self::STORE_PATH, $this->payload());

        $result->assertStatus(201);
        $json = json_decode($result->getJSON(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('menunggu', $json['data']['status']);

        $application = $this->application();
        $this->assertSame(self::NIK, $application['nik']);
        $this->assertSame('Pendaftar Uji', $application['nama_lengkap']);
        $this->assertSame('3271011001', $application['kelurahan_id']);
        $this->assertSame(1, $this->historyCount((int) $application['id'], 'pendaftaran'));
    }

    public function testStoreIsIdempotentForSameRequestIdAndPayload(): void
    {
        $payload = $this->payload();

        $this->post(self::STORE_PATH, $payload)->assertStatus(201);
        $retry = $this->post(self::STORE_PATH, $payload);

        $retry->assertStatus(200);
        $retry->assertJSONFragment(['message' => 'Pengajuan pendaftaran berhasil diterima.']);
        $this->assertSame(1, $this->db->table('pengajuan_pendaftaran_anggota')->countAllResults());
        $this->assertSame(1, $this->db->table('pengajuan_pendaftaran_riwayat')->countAllResults());
    }

    public function testSameNikWithDifferentRequestIdIsRejected(): void
    {
        $this->post(self::STORE_PATH, $this->payload())->assertStatus(201);

        $second = $this->payload();
        $second['request_id'] = 'REQ-20261213-0000000002';

        $result = $this->post(self::STORE_PATH, $second);

        $result->assertStatus(409);
        $result->assertJSONFragment(['message' => 'NIK sudah memiliki pengajuan pendaftaran. Hubungi petugas untuk tindak lanjut.']);
        $this->assertSame(1, $this->db->table('pengajuan_pendaftaran_anggota')->countAllResults());
    }

    public function testRevisionUpdatesApplicationAndHistory(): void
    {
        $store = $this->post(self::STORE_PATH, $this->payload());
        $store->assertStatus(201);
        $nomor = json_decode($store->getJSON(), true, 512, JSON_THROW_ON_ERROR)['data']['nomor_pengajuan'];

        $application = $this->application();
        $this->db->table('pengajuan_pendaftaran_anggota')->where('id', $application['id'])->update([
            'status' => 'perlu_perbaikan',
            'catatan_verifikasi' => 'Perbaiki alamat.',
        ]);

        $revision = $this->payload();
        $revision['request_id'] = 'REQ-20261213-0000000003';
        $revision['alamat_lengkap'] = 'Jl. Perbaikan No. 9';
        $revision['nomor_pengajuan'] = $nomor;

        $result = $this->post(self::REVISE_PATH, $revision);

        $result->assertStatus(201);

        $updated = $this->application();
        $this->assertSame('menunggu', $updated['status']);
        $this->assertSame('Jl. Perbaikan No. 9', $updated['alamat_lengkap']);
        $this->assertNull($updated['catatan_verifikasi']);
        $this->assertSame($nomor, $updated['nomor_pengajuan']);
        $this->assertSame(1, $this->historyCount((int) $updated['id'], 'kirim_ulang'));
    }

    public function testApprovalCreatesMemberAndIsNotRepeatable(): void
    {
        $this->post(self::STORE_PATH, $this->payload())->assertStatus(201);
        $application = $this->application();

        $token = csrf_hash();
        $session = [
            'isLoggedIn' => true,
            'role' => 1,
            'user_id' => 1,
        ];

        $result = $this->withSession($session)->post(self::APPROVE_PATH . $application['id'], [
            'csrf_test_name' => $token,
            'catatan_verifikasi' => 'Disetujui saat uji.',
        ]);

        $result->assertStatus(201);
        $result->assertJSONFragment(['message' => 'Anggota dan akun login berhasil dibuat.']);

        $credentials = json_decode($result->getJSON(), true, 512, JSON_THROW_ON_ERROR)['credentials'];
        $member = $this->db->table('dishub_anggota')->where('anggota_noktp', self::NIK)->get()->getRowArray();

        $this->assertNotNull($member);
        $this->assertSame((int) $application['id'], (int) $member['pendaftaran_id']);
        $this->assertSame(1, (int) $member['must_change_password']);
        $this->assertSame((int) $member['anggota_id'], (int) $this->application()['anggota_id']);
        $this->assertSame('disetujui', $this->application()['status']);
        $this->assertTrue(password_verify($credentials['password'], $member['password']));
        $this->assertSame(1, $this->historyCount((int) $application['id'], 'disetujui'));

        $repeat = $this->withSession($session)->post(self::APPROVE_PATH . $application['id'], [
            'csrf_test_name' => csrf_hash(),
        ]);

        $repeat->assertStatus(409);
        $this->assertSame(1, $this->db->table('dishub_anggota')->where('anggota_noktp', self::NIK)->countAllResults());
    }

    public function testCheckNikReportsExistingApplication(): void
    {
        $this->post(self::STORE_PATH, $this->payload())->assertStatus(201);

        $result = $this->post('api/pendaftaran-anggota/cek-nik', ['nik' => self::NIK]);

        $result->assertStatus(200);
        $result->assertJSONFragment(['available' => false]);
    }

    private function payload(): array
    {
        return [
            'request_id' => 'REQ-20261213-0000000001',
            'nama_lengkap' => 'Pendaftar Uji',
            'nik' => self::NIK,
            'nomor_kk' => '3201010101010003',
            'no_handphone' => '081200000002',
            'tanggal_lahir' => '1992-02-02',
            'tempat_lahir' => 'Bogor',
            'jenis_kelamin' => 'Laki-laki',
            'alamat_lengkap' => 'Jl. Pendaftaran No. 3',
            'provinsi' => 'Jawa Barat',
            'kabupaten_kota' => 'Kota Bogor',
            'kecamatan_id' => '327101',
            'kelurahan_id' => '3271011001',
            'pekerjaan' => 'Karyawan',
            'pendidikan_terakhir' => 'SMA',
            'agama' => 'Islam',
        ];
    }

    private function application(): array
    {
        $row = $this->db->table('pengajuan_pendaftaran_anggota')->orderBy('id', 'DESC')->get()->getRowArray();
        $this->assertNotNull($row);

        return $row;
    }

    private function historyCount(int $applicationId, string $action): int
    {
        return $this->db->table('pengajuan_pendaftaran_riwayat')
            ->where('pengajuan_id', $applicationId)
            ->where('aksi', $action)
            ->countAllResults();
    }
}
