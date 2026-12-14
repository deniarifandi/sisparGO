<?php

namespace Tests\Feature;

use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\Database\FixtureDatabase;
use Tests\Support\DatabaseTestCase;

/**
 * Endpoint mobile per-ID wajib token dan hanya boleh diakses pemilik data.
 */
final class MobileApiAccessTest extends DatabaseTestCase
{
    use FeatureTestTrait;

    private function apiGet(string $path)
    {
        return $this->withHeaders(['Authorization' => 'Bearer ' . FixtureDatabase::API_TOKEN])
            ->get($path);
    }

    public function testDataEndpointRequiresToken(): void
    {
        $this->get('api/listTransaksiApp/' . FixtureDatabase::ANGGOTA_ID)->assertStatus(401);
    }

    public function testMemberCanReadOwnData(): void
    {
        $this->apiGet('api/listTransaksiApp/' . FixtureDatabase::ANGGOTA_ID)->assertStatus(200);
        $this->apiGet('api/profilApp/' . FixtureDatabase::ANGGOTA_ID)->assertStatus(200);
    }

    public function testMemberCannotReadOtherMemberData(): void
    {
        $other = FixtureDatabase::ANGGOTA_ID + 1;

        $this->apiGet('api/listTransaksiApp/' . $other)->assertStatus(403);
        $this->apiGet('api/detailVaApp/' . $other)->assertStatus(403);
        $this->apiGet('api/kta/perpanjangan/' . $other)->assertStatus(403);
    }

    public function testMobileRoutesDeclareAuthToken(): void
    {
        $routes = service('routes');
        $routes->loadRoutes();

        foreach ([
            'api/listTransaksiApp/([0-9]+)',
            'api/listTagihanApp/([0-9]+)',
            'api/detailVaApp/([0-9]+)',
            'api/detailAnggotaApp/([0-9]+)',
            'api/targetSetoranApp/([0-9]+)',
            'api/profilApp/([0-9]+)',
            'api/kta/perpanjangan/([0-9]+)',
        ] as $path) {
            $this->assertContains('authToken', $routes->getFiltersForRoute($path, 'GET'), $path);
        }
    }
}
