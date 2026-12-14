<?php

namespace Tests\Unit;

use App\Libraries\SparkRunner;
use CodeIgniter\Test\CIUnitTestCase;

final class SparkRunnerTest extends CIUnitTestCase
{
    public function testBinaryLooksLikePhp(): void
    {
        $binary = SparkRunner::binary();

        $this->assertTrue(
            $binary === 'php' || str_ends_with(strtolower($binary), 'php') || str_ends_with(strtolower($binary), 'php.exe')
        );
    }

    public function testCommandTargetsSparkAndKeepsArguments(): void
    {
        $command = SparkRunner::command('migrate');

        $this->assertStringContainsString('spark', $command);
        $this->assertStringEndsWith('migrate', $command);
    }

    public function testCommandWithoutArgumentsHasNoTrailingSpace(): void
    {
        $this->assertStringEndsNotWith(' ', SparkRunner::command());
    }
}
