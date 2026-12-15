<?php

namespace Tests\Feature;

use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\Database\FixtureDatabase;
use Tests\Support\DatabaseTestCase;

/**
 * Mengunci bentuk respons JSON endpoint /api/* yang dipakai aplikasi Android.
 * Standar (keputusan 2026-12-14): {"status": true|false, "message"?, "data"?}.
 * Perubahan bentuk di sini = perubahan kontrak; ubah docs/06-api.md dan
 * koordinasikan dengan klien.
 */
final class ApiContractTest extends DatabaseTestCase
{
    use FeatureTestTrait;

    private function apiGet(string $path): array
    {
        $result = $this->withHeaders(['Authorization' => 'Bearer ' . FixtureDatabase::API_TOKEN])
            ->get($path);

        return $this->decode($result);
    }

    private function decode($result, int $status = 200): array
    {
        $result->assertStatus($status);

        return json_decode($result->getJSON(), true, 512, JSON_THROW_ON_ERROR);
    }

    public function testAppVersionUsesStatusBoolean(): void
    {
        $json = $this->decode($this->get('api/app/version'));

        $this->assertTrue($json['status']);
        $this->assertArrayHasKey('data', $json);
        foreach (['latest_version', 'latest_version_code', 'minimum_version_code', 'store_url', 'message'] as $key) {
            $this->assertArrayHasKey($key, $json['data']);
        }
    }

    public function testLegalDocumentsUsesStatusAndData(): void
    {
        $json = $this->decode($this->get('api/legal-documents'));

        $this->assertSame(['status', 'data'], array_keys($json));
        $this->assertTrue($json['status']);
        $this->assertIsArray($json['data']);
    }

    public function testWilayahUsesStatusAndData(): void
    {
        $json = $this->decode($this->get('api/wilayah/provinsi'));

        $this->assertSame(['status', 'data'], array_keys($json));
        $this->assertTrue($json['status']);
        $this->assertIsArray($json['data']);
    }

    public function testCekNikUsesStatusAndAvailable(): void
    {
        $json = $this->decode($this->post('api/pendaftaran-anggota/cek-nik', ['nik' => '3271010101010001']));

        $this->assertTrue($json['status']);
        $this->assertArrayHasKey('available', $json);
        $this->assertArrayHasKey('message', $json);
    }

    public function testErrorUsesStatusFalseWithMessage(): void
    {
        $json = $this->decode($this->post('api/pendaftaran-anggota/cek-nik', ['nik' => '123']), 422);

        $this->assertFalse($json['status']);
        $this->assertArrayHasKey('message', $json);
    }

    public function testProfilAppUsesStatusBoolean(): void
    {
        $json = $this->apiGet('api/profilApp/' . FixtureDatabase::ANGGOTA_ID);

        $this->assertTrue($json['status']);
    }

    public function testListTransaksiAppUsesStatusBoolean(): void
    {
        $json = $this->apiGet('api/listTransaksiApp/' . FixtureDatabase::ANGGOTA_ID);

        $this->assertTrue($json['status']);
    }

    public function testKtaProfilAppReturnsDataAndPerson(): void
    {
        $json = $this->apiGet('api/ktaProfilApp/' . FixtureDatabase::ANGGOTA_ID);

        $this->assertTrue($json['status']);
        $this->assertArrayHasKey('data', $json);
        $this->assertArrayHasKey('person', $json);
    }

    public function testDetailAnggotaAppUsesStatusAndData(): void
    {
        $json = $this->apiGet('api/detailAnggotaApp/' . FixtureDatabase::ANGGOTA_ID);

        $this->assertTrue($json['status']);
        $this->assertArrayHasKey('data', $json);
    }

    public function testDetailTitparAppUsesStatusAndData(): void
    {
        $json = $this->apiGet('api/detailTitparApp/' . FixtureDatabase::ANGGOTA_ID);

        $this->assertTrue($json['status']);
        $this->assertArrayHasKey('data', $json);
    }

    public function testAnggotaAktifAppUsesStatusAndData(): void
    {
        $json = $this->apiGet('api/anggotaAktifApp');

        $this->assertTrue($json['status']);
        $this->assertArrayHasKey('data', $json);
    }

    public function testKtaPerpanjanganStatusUsesStatusAndData(): void
    {
        $json = $this->apiGet('api/kta/perpanjangan/' . FixtureDatabase::ANGGOTA_ID . '/status');

        $this->assertTrue($json['status']);
        $this->assertArrayHasKey('data', $json);
    }

    public function testKtaAnggotaAppRequiresPersonIds(): void
    {
        $result = $this->withHeaders(['Authorization' => 'Bearer ' . FixtureDatabase::API_TOKEN])
            ->get('api/ktaAnggotaApp/' . FixtureDatabase::TITPAR_ID);
        $json = $this->decode($result, 400);

        $this->assertFalse($json['status']);
        $this->assertArrayHasKey('message', $json);
    }

    public function testTargetSetoranAppUsesStatusAndData(): void
    {
        $json = $this->apiGet('api/targetSetoranApp/' . FixtureDatabase::ANGGOTA_ID);

        $this->assertTrue($json['status']);
        $this->assertArrayHasKey('data', $json);
        $this->assertIsArray($json['data']);
    }
}
