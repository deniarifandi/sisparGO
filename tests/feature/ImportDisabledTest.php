<?php

namespace Tests\Feature;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Fitur import dinonaktifkan secara default (Config\Features::importEnabled).
 * Route tetap terdaftar, tetapi controller selalu 404 selama flag mati.
 */
final class ImportDisabledTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private function adminSession(): self
    {
        return $this->withSession([
            'isLoggedIn' => true,
            'role' => 2,
            'user_id' => 3,
            'nama' => 'Tester',
        ]);
    }

    public function testFeatureIsDisabledByDefault(): void
    {
        $this->assertFalse(config('Features')->importEnabled);
    }

    public function testImportPageIsNotFoundWhenDisabled(): void
    {
        $this->adminSession()->get('import')->assertStatus(404);
    }

    public function testImportEndpointsAreNotFoundWhenDisabled(): void
    {
        $this->adminSession()->get('import/anggota-foto-json')->assertStatus(404);
    }

    public function testLegacyPhotoSyncRoutesAreRemoved(): void
    {
        $routes = service('routes');
        $routes->loadRoutes();

        $get = $routes->getRoutes('get');
        $this->assertArrayNotHasKey('import/photos', $get);
        $this->assertArrayNotHasKey('import/sync-anggota-foto', $get);
    }
}
