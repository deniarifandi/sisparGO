<?php

namespace Tests\Unit;

use App\Libraries\ProjectBrief;
use CodeIgniter\Test\CIUnitTestCase;

final class ProjectBriefTest extends CIUnitTestCase
{
    public function testRouteCountIsDetected(): void
    {
        $this->assertGreaterThan(100, (new ProjectBrief())->routeCount());
    }

    public function testTestFilesAndMethodsAreDetected(): void
    {
        $this->assertGreaterThan(10, ProjectBrief::testFileCount());
        $this->assertGreaterThan(80, ProjectBrief::testMethodCount());
    }

    public function testFlagsAreBooleansAndDefaultOff(): void
    {
        $flags = (new ProjectBrief())->flags();

        $this->assertIsBool($flags['import']);
        $this->assertIsBool($flags['bank']);
        $this->assertFalse($flags['import']);
        $this->assertFalse($flags['bank']);
    }
}
