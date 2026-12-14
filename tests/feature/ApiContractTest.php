<?php

namespace Tests\Feature;

use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\Database\FixtureDatabase;
use Tests\Support\DatabaseTestCase;

/**
 * Mengunci bentuk respons JSON endpoint /api/* yang dipakai aplikasi Android.
 * Mengikuti pola di docs/06-api.md § Konvensi respons. Perubahan bentuk di
 * sini = perubahan kontrak; ubah dokumen dan koordinasikan dengan klien.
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

    public function testAppVersionUsesStatusString(): void
    {
        $json = $this->decode($this->get('api/app/version'));

        $this->assertSame('success', $json['status']);
        $this->assertArrayHasKey('data', $json);
    }

    public function testLegalDocumentsWrapsDataOnly(): void
    {
        $json = $this->decode($this->get('api/legal-documents'));

        $this->assertSame(['data'], array_keys($json));
        $this->assertIsArray($json['data']);
    }

    public function testWilayahReturnsRawArray(): void
    {
        $json = $this->decode($this->get('api/wilayah/provinsi'));

        $this->assertIsArray($json);
        $this->assertArrayNotHasKey('status', $json);
    }

    public function testCekNikUsesAvailableAndMessage(): void
    {
        $json = $this->decode($this->post('api/pendaftaran-anggota/cek-nik', ['nik' => '3271010101010001']));

        $this->assertArrayHasKey('available', $json);
        $this->assertArrayHasKey('message', $json);
        $this->assertArrayNotHasKey('status', $json);
    }

    public function testProfilAppUsesStatusSuccess(): void
    {
        $json = $this->apiGet('api/profilApp/' . FixtureDatabase::ANGGOTA_ID);

        $this->assertSame('success', $json['status']);
    }

    public function testListTransaksiAppUsesStatusSuccess(): void
    {
        $json = $this->apiGet('api/listTransaksiApp/' . FixtureDatabase::ANGGOTA_ID);

        $this->assertSame('success', $json['status']);
    }

    public function testKtaProfilAppReturnsDataAndPerson(): void
    {
        $json = $this->apiGet('api/ktaProfilApp/' . FixtureDatabase::ANGGOTA_ID);

        $this->assertSame('success', $json['status']);
        $this->assertArrayHasKey('data', $json);
        $this->assertArrayHasKey('person', $json);
    }

    public function testKtaAnggotaAppRequiresPersonIds(): void
    {
        $result = $this->withHeaders(['Authorization' => 'Bearer ' . FixtureDatabase::API_TOKEN])
            ->get('api/ktaAnggotaApp/' . FixtureDatabase::TITPAR_ID);
        $json = $this->decode($result, 400);

        $this->assertSame('error', $json['status']);
        $this->assertArrayHasKey('message', $json);
    }
}
