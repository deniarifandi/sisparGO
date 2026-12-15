<?php

namespace Tests\Feature;

use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\DatabaseTestCase;

/**
 * Access-control characterization for backoffice surfaces that were reachable
 * anonymously (legal documents, JSON photo import, chat client lookup) and for
 * destructive user management.
 */
final class AdminSurfaceAccessTest extends DatabaseTestCase
{
    use FeatureTestTrait;

    private function adminSession(int $role, int $userId): self
    {
        return $this->withSession([
            'isLoggedIn' => true,
            'role' => $role,
            'user_id' => $userId,
            'nama' => 'Tester',
        ]);
    }

    public function testProtectedRoutesDeclareAuthAndRoleFilters(): void
    {
        $routes = service('routes');
        $routes->loadRoutes();

        $this->assertContains('authGuard', $routes->getFiltersForRoute('legal-documents', 'GET'));
        $this->assertContains('authGuard', $routes->getFiltersForRoute('legal-documents/save', 'POST'));
        $this->assertContains('role:0,1,2,3', $routes->getFiltersForRoute('legal-documents/save', 'POST'));
        $this->assertContains('authGuard', $routes->getFiltersForRoute('app-version', 'GET'));
        $this->assertContains('authGuard', $routes->getFiltersForRoute('app-version/save', 'POST'));
        $this->assertContains('csrf', $routes->getFiltersForRoute('app-version/save', 'POST'));
        $this->assertContains('role:0,1,2,3', $routes->getFiltersForRoute('app-version/save', 'POST'));

        $this->assertContains('authGuard', $routes->getFiltersForRoute('import/anggota-foto-json', 'POST'));
        $this->assertContains('role:0,1,2,3', $routes->getFiltersForRoute('import/anggota-foto-json', 'POST'));

        $this->assertContains('authGuard', $routes->getFiltersForRoute('chat-room/search-client', 'GET'));
        $this->assertContains('authGuard', $routes->getFiltersForRoute('chat-room/admin-start', 'POST'));
    }

    public function testGuestCannotOpenLegalDocuments(): void
    {
        $result = $this->get('legal-documents');

        $result->assertRedirect();
        $result->assertRedirectTo(base_url('login'));
    }

    public function testRoleFourCanReadButNotUpdateLegalDocuments(): void
    {
        $view = $this->adminSession(4, 4)->get('legal-documents');
        $view->assertStatus(200);

        $result = $this->adminSession(4, 4)->post('legal-documents/save', [
            csrf_token() => csrf_hash(),
            'legal_id' => 1,
            'title' => 'Diubah Pengawas',
            'content' => 'Tidak boleh tersimpan.',
        ]);

        $result->assertStatus(302);

        $row = $this->db->table('legal_documents')->where('legal_id', 1)->get()->getRowArray();
        $this->assertSame('Kebijakan Privasi Fixture', $row['title']);
    }

    public function testPhotoJsonImportRequiresBackofficeRole(): void
    {
        $guest = $this->get('import/anggota-foto-json');
        $guest->assertRedirectTo(base_url('login'));

        $pengawas = $this->adminSession(4, 4)->get('import/anggota-foto-json');
        $pengawas->assertStatus(302);
    }

    public function testChatClientEndpointsRequireLogin(): void
    {
        $search = $this->get('chat-room/search-client?q=budi');
        $search->assertRedirectTo(base_url('login'));

        $start = $this->post('chat-room/admin-start', ['client_id' => 5]);
        $start->assertRedirectTo(base_url('login'));
    }

    public function testLowerRoleCannotDeletePeerOrSuperadmin(): void
    {
        $this->adminSession(2, 3)->post('user/userdelete/2')->assertRedirect();
        $this->assertNotNull($this->db->table('users')->where('user_id', 2)->get()->getRowArray());

        $this->adminSession(2, 3)->post('user/userdelete/1')->assertRedirect();
        $this->assertNotNull($this->db->table('users')->where('user_id', 1)->get()->getRowArray());

        $this->adminSession(4, 4)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('user/userdelete/3')
            ->assertStatus(403);
        $this->assertNotNull($this->db->table('users')->where('user_id', 3)->get()->getRowArray());
    }

    public function testManagerCanDeleteLowerRoleUser(): void
    {
        $this->adminSession(2, 3)->post('user/userdelete/4')->assertRedirect();

        $this->assertNull($this->db->table('users')->where('user_id', 4)->get()->getRowArray());
    }

    public function testOperationalMutationsRequireRoleUpToThree(): void
    {
        $routes = service('routes');
        $routes->loadRoutes();

        foreach ([
            ['transaksi/store', 'POST'],
            ['anggota/store', 'POST'],
            ['titpar/store', 'POST'],
            ['titpargrup/store', 'POST'],
            ['tiket/store', 'POST'],
            ['va-owner/store', 'POST'],
            ['kta/approve', 'POST'],
        ] as [$path, $verb]) {
            $filters = $routes->getFiltersForRoute($path, $verb);

            $this->assertContains('authGuard', $filters, $path . ' harus memakai authGuard');
            $this->assertContains('role:0,1,2,3', $filters, $path . ' harus memakai role:0,1,2,3');
        }
    }

    public function testAdminPendaftaranRoutesRequireOperationalRole(): void
    {
        $routes = service('routes');
        $routes->loadRoutes();

        foreach ([
            ['admin/pendaftaran-anggota', 'GET'],
            ['admin/pendaftaran-anggota/detail/([0-9]+)', 'GET'],
            ['admin/pendaftaran-anggota/dokumen/([0-9]+)/([^/]+)', 'GET'],
        ] as [$path, $verb]) {
            $filters = $routes->getFiltersForRoute($path, $verb);

            $this->assertContains('role:0,1,2,3', $filters, $verb . ' ' . $path);
        }
    }

    public function testPotensiChangesRequireRoleUpToTwo(): void
    {
        $routes = service('routes');
        $routes->loadRoutes();

        foreach ([
            ['potensi/create/([0-9]+)', 'GET'],
            ['potensi/store/([0-9]+)', 'POST'],
            ['potensi/edit/([0-9]+)', 'GET'],
            ['potensi/update/([0-9]+)', 'POST'],
            ['potensi/riwayat/edit/([0-9]+)', 'GET'],
            ['potensi/riwayat/update/([0-9]+)', 'POST'],
            ['potensi/riwayat/delete/([0-9]+)', 'POST'],
            ['potensi/delete/([0-9]+)', 'GET'],
        ] as [$path, $verb]) {
            $filters = $routes->getFiltersForRoute($path, $verb);

            $this->assertContains('role:0,1,2', $filters, $verb . ' ' . $path);
        }
    }

    public function testUserManagementMutationsRequireRoleUpToTwo(): void
    {
        $routes = service('routes');
        $routes->loadRoutes();

        foreach ([['user/store', 'POST'], ['user/userdelete/([0-9]+)', 'POST']] as [$path, $verb]) {
            $filters = $routes->getFiltersForRoute($path, $verb);

            $this->assertContains('role:0,1,2', $filters, $path . ' harus memakai role:0,1,2');
        }
    }

    public function testLegacyPasswordMigrationRouteIsRemoved(): void
    {
        $routes = service('routes');
        $routes->loadRoutes();

        $this->assertArrayNotHasKey(
            'admin/maintenance/hash-legacy-passwords',
            $routes->getRoutes('post')
        );
    }

    public function testPengawasCanUpdateOwnProfileOnly(): void
    {
        $this->adminSession(4, 4)
            ->post('user/update/4', ['nama' => 'Pengawas Baru', 'username' => 'pengawas', 'role' => 4])
            ->assertRedirect();

        $own = $this->db->table('users')->where('user_id', 4)->get()->getRowArray();
        $this->assertSame('Pengawas Baru', $own['nama']);

        $this->adminSession(4, 4)
            ->post('user/update/3', ['nama' => 'Diubah', 'username' => 'admin2', 'role' => 4])
            ->assertRedirect();

        $other = $this->db->table('users')->where('user_id', 3)->get()->getRowArray();
        $this->assertSame('Admin Dua', $other['nama']);
    }

    public function testUserManagementRoutesDeclareRoleFilters(): void
    {
        $routes = service('routes');
        $routes->loadRoutes();

        foreach ([
            ['user/list', 'GET'],
            ['user/data', 'POST'],
            ['user/create', 'GET'],
            ['user/store', 'POST'],
            ['user/userdelete/([0-9]+)', 'POST'],
        ] as [$path, $method]) {
            $filters = $routes->getFiltersForRoute($path, $method);

            $this->assertContains('role:0,1,2', $filters, $method . ' ' . $path);
        }

        $this->assertContains('role:0', $routes->getFiltersForRoute('user/login-attempts', 'GET'));
        $this->assertContains('role:0', $routes->getFiltersForRoute('user/login-attempts/reset', 'POST'));
    }

    public function testPengawasCannotOpenUserManagement(): void
    {
        $this->adminSession(4, 4)->get('user/list')->assertRedirect();
        $this->adminSession(4, 4)->get('user/login-attempts')->assertRedirect();
        $this->adminSession(2, 3)->get('user/list')->assertStatus(200);
    }

    public function testManagerCannotEditSuperadminButCanEditSelf(): void
    {
        $this->adminSession(2, 3)->get('user/edit/1')->assertRedirect();
        $this->adminSession(2, 3)->get('user/edit/3')->assertStatus(200);

        $this->adminSession(4, 4)->get('user/edit/4')->assertStatus(200);
        $this->adminSession(4, 4)->get('user/edit/3')->assertRedirect();
    }

    public function testAppVersionManifestCanBeManagedFromDashboard(): void
    {
        $this->adminSession(2, 3)->get('app-version')->assertStatus(200);

        $result = $this->adminSession(2, 3)->post('app-version/save', [
            csrf_token() => csrf_hash(),
            'latest_version' => '2.1.0',
            'latest_version_code' => 19,
            'minimum_version_code' => 10,
            'store_url' => 'https://play.google.com/store/apps/details?id=com.dishubkotabogor.sispargo',
            'message' => 'Versi baru tersedia.',
        ]);
        $result->assertRedirect();

        $row = $this->db->table('app_version')->where('id', 1)->get()->getRowArray();
        $this->assertSame('2.1.0', $row['latest_version']);
        $this->assertSame(19, (int) $row['latest_version_code']);
        $this->assertSame(3, (int) $row['updated_by']);

        $json = json_decode($this->get('api/app/version')->getJSON(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('2.1.0', $json['data']['latest_version']);
        $this->assertSame(19, $json['data']['latest_version_code']);

        $this->adminSession(4, 4)->post('app-version/save', [
            csrf_token() => csrf_hash(),
            'latest_version' => '9.9.9',
            'latest_version_code' => 99,
            'minimum_version_code' => 10,
            'message' => 'Tidak boleh.',
        ])->assertRedirect();
        $this->assertSame('2.1.0', $this->db->table('app_version')->where('id', 1)->get()->getRowArray()['latest_version']);
    }
}
