<?php

namespace Tests\Feature;

use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\Database\FixtureDatabase;
use Tests\Support\DatabaseTestCase;

/**
 * Characterization tests for the mobile kendala endpoints: they require a
 * per-user bearer token and only expose data owned by that member.
 */
final class KendalaApiAccessTest extends DatabaseTestCase
{
    use FeatureTestTrait;

    private function token(string $value = FixtureDatabase::API_TOKEN): self
    {
        return $this->withHeaders(['Authorization' => 'Bearer ' . $value]);
    }

    public function testGuestIsRejected(): void
    {
        $this->get('kendala/getvalist/' . FixtureDatabase::ANGGOTA_ID)->assertStatus(401);
    }

    public function testLegacySharedTokenIsRejected(): void
    {
        $this->token('Q%IOr4V=01KdcuZ1%)ns9Vf')
            ->get('kendala/getvalist/' . FixtureDatabase::ANGGOTA_ID)
            ->assertStatus(401);
    }

    public function testUnknownTokenIsRejected(): void
    {
        $this->token('tidak-ada-di-database-0123456789')
            ->get('kendala/getvalist/' . FixtureDatabase::ANGGOTA_ID)
            ->assertStatus(401);
    }

    public function testMemberCanReadOwnVaList(): void
    {
        $result = $this->token()->get('kendala/getvalist/' . FixtureDatabase::ANGGOTA_ID);

        $result->assertStatus(200);
        $result->assertJSONFragment(['status' => true]);
        $result->assertSee(FixtureDatabase::VA);
    }

    public function testMemberCannotReadAnotherMembersVaList(): void
    {
        $this->token()
            ->get('kendala/getvalist/' . (FixtureDatabase::ANGGOTA_ID + 1))
            ->assertStatus(403);
    }

    public function testMemberCanReadOwnKendalaHistory(): void
    {
        $result = $this->token()->get('kendala/history/' . FixtureDatabase::VA);

        $result->assertStatus(200);
        $json = json_decode($result->getJSON(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertTrue($json['status']);
        $this->assertIsBool($json['status']);
    }

    public function testMemberCanReadOwnKendalaDataWithStatusBoolean(): void
    {
        $result = $this->token()->get('kendala/getdata/' . FixtureDatabase::ANGGOTA_ID);

        $result->assertStatus(200);
        $json = json_decode($result->getJSON(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertTrue($json['status']);
        $this->assertIsBool($json['status']);
        $this->assertArrayHasKey('data', $json);
    }

    public function testMemberCannotReadForeignKendalaHistory(): void
    {
        $this->token()->get('kendala/history/9999999999999999')->assertStatus(403);
    }

    public function testMemberCannotUploadForForeignVaOwner(): void
    {
        $this->token()
            ->post('kendala/upload', ['title' => 'hujan', 'va_id' => 999])
            ->assertStatus(403);
    }
}
