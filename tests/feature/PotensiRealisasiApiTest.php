<?php

namespace Tests\Feature;

use CodeIgniter\Test\FeatureTestTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Database\FixtureDatabase;
use Tests\Support\DatabaseTestCase;

/**
 * Characterization tests for the potensi/realisasi API input contract and
 * ownership guard. Requests use the fixture member token.
 */
final class PotensiRealisasiApiTest extends DatabaseTestCase
{
    use FeatureTestTrait;

    private function apiGet(string $path)
    {
        return $this->withHeaders(['Authorization' => 'Bearer ' . FixtureDatabase::API_TOKEN])
            ->get($path);
    }

    #[DataProvider('invalidYearProvider')]
    public function testInvalidYearIsRejected(string $tahun): void
    {
        $result = $this->apiGet('api/transaksi/va/' . FixtureDatabase::VA . '/potensi-realisasi?tahun=' . rawurlencode($tahun));

        $result->assertStatus(400);
        $result->assertJSONFragment(['status' => 'error']);
    }

    public function testForeignVaIsRejected(): void
    {
        $result = $this->apiGet('api/transaksi/va/9999999999999999/potensi-realisasi?tahun=2025');

        $result->assertStatus(403);
    }

    public static function invalidYearProvider(): array
    {
        return [
            'letters' => ['abcd'],
            'too short' => ['26'],
            'too long' => ['20261'],
            'below range' => ['1899'],
            'above range' => ['10000'],
            'decimal' => ['2026.5'],
        ];
    }

    public function testInvalidYearIsRejectedForYearlyEndpoint(): void
    {
        $result = $this->apiGet('api/transaksi/va/' . FixtureDatabase::VA . '/potensi-realisasi/tahunan?tahun=abc');

        $result->assertStatus(400);
        $result->assertJSONFragment(['status' => 'error']);
    }
}
