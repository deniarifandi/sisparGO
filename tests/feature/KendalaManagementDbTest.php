<?php

namespace Tests\Feature;

use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\DatabaseTestCase;

/**
 * DB-backed characterization for the kendala management actions.
 *
 * Route access itself is covered by KendalaAccessTest; this test asserts that
 * permitted roles actually persist the approval/rejection/potongan changes.
 */
final class KendalaManagementDbTest extends DatabaseTestCase
{
    use FeatureTestTrait;

    public function testApproverRolePersistsApproval(): void
    {
        $result = $this->adminSession(1, 2)->post('kendala/approve', ['id' => 2]);

        $result->assertStatus(200);
        $result->assertJSONFragment(['status' => 'success']);

        $row = $this->kendala(2);
        $this->assertSame('1', (string) $row['approval']);
        $this->assertSame(2, (int) $row['approved_by']);
    }

    public function testSecondRolePersistsRejection(): void
    {
        $result = $this->adminSession(2, 3)->post('kendala/reject', ['id' => 3]);

        $result->assertStatus(200);
        $result->assertJSONFragment(['status' => 'success']);

        $row = $this->kendala(3);
        $this->assertSame('2', (string) $row['approval']);
        $this->assertSame(3, (int) $row['approved_by']);
    }

    public function testThirdRoleUpdatesPotonganCategory(): void
    {
        $result = $this->adminSession(3, 4)->post('kendala/updatePotongan', [
            'id' => 2,
            'kategori' => 3,
        ]);

        $result->assertStatus(200);
        $result->assertJSONFragment(['status' => 'success']);

        $this->assertSame(3, (int) $this->kendala(2)['kategori']);
    }

    public function testReadOnlyRoleCannotWrite(): void
    {
        $result = $this->adminSession(4, 4)->post('kendala/approve', ['id' => 2]);

        $result->assertStatus(403);
        $result->assertJSONFragment(['status' => 'error']);

        $this->assertSame('0', (string) $this->kendala(2)['approval']);
    }

    private function adminSession(int $role, int $userId)
    {
        return $this->withSession([
            'isLoggedIn' => true,
            'role' => $role,
            'user_id' => $userId,
        ]);
    }

    private function kendala(int $id): array
    {
        $row = $this->db->table('kendala')->where('kendala_id', $id)->get()->getRowArray();
        $this->assertNotNull($row);

        return $row;
    }
}
