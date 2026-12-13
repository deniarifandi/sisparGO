<?php

namespace Tests\Feature;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Characterization tests for kendala route access after the 2026-12-13
 * hardening: backoffice list requires login, management requires role 0-3.
 */
final class KendalaAccessTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    protected function setUp(): void
    {
        parent::setUp();
        $_COOKIE = [];
    }

    public function testRouteFiltersAreRegistered(): void
    {
        $routes = service('routes');
        $routes->loadRoutes();

        foreach ([
            'kendalaadmin' => 'GET',
            'kendalaadminsave' => 'POST',
            'kendala/approve' => 'POST',
            'kendala/reject' => 'POST',
            'kendala/updatePotongan' => 'POST',
        ] as $path => $verb) {
            $filters = $routes->getFiltersForRoute($path, $verb);

            $this->assertContains('authGuard', $filters, $path . ' harus memakai authGuard');
            $this->assertContains('role:0,1,2,3', $filters, $path . ' harus memakai role:0,1,2,3');
        }

        $this->assertContains('authGuard', $routes->getFiltersForRoute('kendalaindex', 'GET'));
        $this->assertContains('authToken', $routes->getFiltersForRoute('kendala/getvalist/([0-9]+)', 'GET'));
        $this->assertContains('authToken', $routes->getFiltersForRoute('kendala/history/([0-9]+)', 'GET'));
        $this->assertContains('authToken', $routes->getFiltersForRoute('kendala/upload', 'POST'));
        $this->assertContains('authToken', $routes->getFiltersForRoute('kendala/getdata/([0-9]+)', 'GET'));
    }

    public function testGuestCannotOpenBackofficeList(): void
    {
        $result = $this->withSession([])->get('kendalaindex');

        $result->assertRedirect();
        $result->assertRedirectTo(base_url('login'));
    }

    public function testGuestCannotPostApproval(): void
    {
        $result = $this->withSession([])->post('kendala/approve', ['id' => 1]);

        $result->assertRedirect();
    }

    public function testRoleFourCannotOpenAdminForm(): void
    {
        $result = $this->withSession(['isLoggedIn' => true, 'role' => 4])->get('kendalaadmin');

        $result->assertStatus(302);
    }

    public function testRoleFourCannotApproveAjax(): void
    {
        $result = $this
            ->withSession(['isLoggedIn' => true, 'role' => 4])
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('kendala/approve', ['id' => 1]);

        $result->assertStatus(403);
        $result->assertJSONFragment(['status' => 'error']);
    }

    public function testRoleFourCannotRejectAjax(): void
    {
        $result = $this
            ->withSession(['isLoggedIn' => true, 'role' => 4])
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('kendala/reject', ['id' => 1]);

        $result->assertStatus(403);
    }

    public function testRoleFourCannotUpdatePotonganAjax(): void
    {
        $result = $this
            ->withSession(['isLoggedIn' => true, 'role' => 4])
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('kendala/updatePotongan', ['id' => 1, 'kategori' => 2]);

        $result->assertStatus(403);
    }
}
