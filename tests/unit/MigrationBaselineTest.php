<?php

namespace Tests\Unit;

use App\Libraries\MigrationBaseline;
use Tests\Support\DatabaseTestCase;

final class MigrationBaselineTest extends DatabaseTestCase
{
    public function testParseFilename(): void
    {
        $this->assertSame(
            [
                'version' => '2026-12-14-000001',
                'class' => 'App\\Database\\Migrations\\CreateApiTokens',
            ],
            MigrationBaseline::parseFilename('2026-12-14-000001_CreateApiTokens.php')
        );

        $this->assertNull(MigrationBaseline::parseFilename('bukan-migrasi.php'));
    }

    public function testPendingListsMigrationFiles(): void
    {
        $pending = (new MigrationBaseline($this->db))->pending();
        $versions = array_column($pending, 'version');

        $this->assertContains('2026-10-14-000003', $versions);
        $this->assertContains('2026-12-14-000001', $versions);
    }

    public function testMarkAppliedIsIdempotent(): void
    {
        $baseline = new MigrationBaseline($this->db);

        $this->assertSame(2, $baseline->markApplied(['2026-10-14-000003', '2026-12-14-000001']));

        $versions = array_column($baseline->pending(), 'version');
        $this->assertNotContains('2026-10-14-000003', $versions);
        $this->assertNotContains('2026-12-14-000001', $versions);

        $this->assertSame(0, $baseline->markApplied(['2026-10-14-000003']));
        $this->assertSame(2, $this->db->table('migrations')->countAllResults());
    }

    public function testMarkAppliedIgnoresUnknownVersion(): void
    {
        $baseline = new MigrationBaseline($this->db);

        $this->assertSame(0, $baseline->markApplied(['2099-01-01-000000']));
    }
}
