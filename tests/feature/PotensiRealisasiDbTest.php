<?php

namespace Tests\Feature;

use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\Database\FixtureDatabase;
use Tests\Support\DatabaseTestCase;

/**
 * DB-backed characterization for potensi/realisasi aggregation.
 *
 * Fixture: one VA with a 2,800,000/month potential for 2025, two 2025
 * transactions, one approved 2025 kendala (category 2 => 50%), one pending
 * kendala, one approved 2024 kendala and one deleted kendala.
 */
final class PotensiRealisasiDbTest extends DatabaseTestCase
{
    use FeatureTestTrait;

    private const YEAR = 2025;

    public function testMonthlyAggregationIncludesApprovedKendala(): void
    {
        $json = $this->getJson('api/transaksi/va/' . FixtureDatabase::VA . '/potensi-realisasi?tahun=' . self::YEAR);

        $this->assertSame('success', $json['status']);
        $this->assertSame(self::YEAR, $json['data']['tahun']);
        $this->assertCount(12, $json['data']['bulanan']);

        $january = $this->month($json['data']['bulanan'], 1);
        $this->assertEqualsWithDelta(2800000.0, $january['potensi'], 0.01);
        $this->assertEqualsWithDelta(0.0, $january['pengurangan_kendala'], 0.01);
        $this->assertEqualsWithDelta(0.0, $january['realisasi'], 0.01);

        $march = $this->month($json['data']['bulanan'], 3);
        $expectedReduction = (2800000 / 31) * 0.5;
        $this->assertEqualsWithDelta($expectedReduction, $march['pengurangan_kendala'], 0.01);
        $this->assertEqualsWithDelta(2800000 - $expectedReduction, $march['potensi_setelah_kendala'], 0.01);
        $this->assertEqualsWithDelta(1000000.0, $march['realisasi'], 0.01);
        $this->assertEqualsWithDelta(1000000 - (2800000 - $expectedReduction), $march['selisih'], 0.01);
        $this->assertSame('2025-01-01', $march['snapshot_mulai']);

        $april = $this->month($json['data']['bulanan'], 4);
        $this->assertEqualsWithDelta(0.0, $april['pengurangan_kendala'], 0.01);
        $this->assertEqualsWithDelta(500000.0, $april['realisasi'], 0.01);
    }

    public function testYearlyAggregationExcludesOtherYearsAndDeletedKendala(): void
    {
        $json = $this->getJson('api/transaksi/va/' . FixtureDatabase::VA . '/potensi-realisasi?tahun=' . self::YEAR);

        $this->assertCount(1, $json['data']['tahunan']);

        $year = $json['data']['tahunan'][0];
        $expectedReduction = (2800000 / 31) * 0.5;

        $this->assertSame(self::YEAR, $year['tahun']);
        $this->assertSame(12, $year['bulan_sampai']);
        $this->assertEqualsWithDelta(33600000.0, $year['potensi'], 0.01);
        $this->assertEqualsWithDelta($expectedReduction, $year['pengurangan_kendala'], 0.01);
        $this->assertEqualsWithDelta(33600000 - $expectedReduction, $year['potensi_setelah_kendala'], 0.01);
        $this->assertEqualsWithDelta(1500000.0, $year['realisasi'], 0.01);
    }

    public function testYearlyEndpointOmitsMonthlyDetail(): void
    {
        $json = $this->getJson('api/transaksi/va/' . FixtureDatabase::VA . '/potensi-realisasi/tahunan?tahun=' . self::YEAR);

        $this->assertSame('success', $json['status']);
        $this->assertArrayNotHasKey('bulanan', $json['data']);
        $this->assertArrayHasKey('tahunan', $json['data']);
    }

    public function testUnknownVaReturnsForbidden(): void
    {
        $result = $this->withHeaders(['Authorization' => 'Bearer ' . FixtureDatabase::API_TOKEN])
            ->get('api/transaksi/va/99999999/potensi-realisasi?tahun=' . self::YEAR);

        $result->assertStatus(403);
        $result->assertJSONFragment(['status' => false]);
    }

    private function getJson(string $path): array
    {
        $result = $this->withHeaders(['Authorization' => 'Bearer ' . FixtureDatabase::API_TOKEN])
            ->get($path);
        $result->assertStatus(200);
        $result->assertJSONFragment(['status' => 'success']);

        return json_decode($result->getJSON(), true, 512, JSON_THROW_ON_ERROR);
    }

    private function month(array $rows, int $month): array
    {
        foreach ($rows as $row) {
            if ((int) $row['bulan'] === $month) {
                return $row;
            }
        }

        $this->fail('Bulan ' . $month . ' tidak ada pada respons.');
    }
}
