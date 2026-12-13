<?php

namespace Tests\Feature;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Characterization tests for the potensi/realisasi API input contract.
 *
 * The `tahun` guard runs before any database access, so these tests are safe
 * without fixtures. Happy-path aggregation is covered by the manual test
 * tests/manual/realisasi_performance.php.
 */
final class PotensiRealisasiApiTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    #[DataProvider('invalidYearProvider')]
    public function testInvalidYearIsRejected(string $tahun): void
    {
        $result = $this->get('api/transaksi/va/123/potensi-realisasi?tahun=' . rawurlencode($tahun));

        $result->assertStatus(400);
        $result->assertJSONFragment(['status' => 'error']);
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
        $result = $this->get('api/transaksi/va/123/potensi-realisasi/tahunan?tahun=abc');

        $result->assertStatus(400);
        $result->assertJSONFragment(['status' => 'error']);
    }
}
