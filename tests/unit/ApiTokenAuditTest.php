<?php

namespace Tests\Unit;

use App\Libraries\ApiTokenAudit;
use Tests\Support\Database\FixtureDatabase;
use Tests\Support\DatabaseTestCase;

final class ApiTokenAuditTest extends DatabaseTestCase
{
    public function testTokenPatternMatchesIssuedTokens(): void
    {
        $issued = bin2hex(random_bytes(32));

        $this->assertTrue(ApiTokenAudit::isValidToken($issued));
        $this->assertTrue(ApiTokenAudit::isValidToken(FixtureDatabase::API_TOKEN));
        $this->assertFalse(ApiTokenAudit::isValidToken(null));
        $this->assertFalse(ApiTokenAudit::isValidToken(''));
        $this->assertFalse(ApiTokenAudit::isValidToken('pendek'));
        $this->assertFalse(ApiTokenAudit::isValidToken('Q%IOr4V=01KdcuZ1%)ns9Vf'));
    }

    public function testReportDetectsInvalidDuplicateAndOrphan(): void
    {
        $this->db->table('api_tokens')->insertBatch([
            ['user_id' => FixtureDatabase::ANGGOTA_ID, 'token' => 'token dengan spasi'],
            ['user_id' => 999, 'token' => 'valid-looking-0123456789abcdef'],
            ['user_id' => FixtureDatabase::ANGGOTA_ID, 'token' => FixtureDatabase::API_TOKEN],
        ]);

        $report = (new ApiTokenAudit($this->db))->report();

        $this->assertSame(4, $report['total']);
        $this->assertSame(3, $report['valid']);
        $this->assertCount(1, $report['invalid']);
        $this->assertSame(2, $report['duplicates'][0]['jumlah']);
        $this->assertCount(1, $report['orphans']);
    }

    public function testPruneRemovesInvalidAndOrphanOnly(): void
    {
        $this->db->table('api_tokens')->insertBatch([
            ['user_id' => FixtureDatabase::ANGGOTA_ID, 'token' => 'token dengan spasi'],
            ['user_id' => 999, 'token' => 'valid-looking-0123456789abcdef'],
        ]);

        $audit  = new ApiTokenAudit($this->db);
        $report = $audit->report();

        $deleted = $audit->prune($report);

        $this->assertSame(2, $deleted);
        $this->assertSame(1, $this->db->table('api_tokens')->countAllResults());

        $row = $this->db->table('api_tokens')->get()->getRowArray();
        $this->assertSame(FixtureDatabase::API_TOKEN, $row['token']);
    }
}
