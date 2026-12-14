<?php

namespace Tests\Unit;

use App\Commands\PruneLogs;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Retensi log: berkas lebih tua dari batas dihapus, berkas lain dipertahankan.
 */
final class PruneLogsTest extends CIUnitTestCase
{
    /** 2026-12-14 12:00 waktu lokal, sama dengan zona waktu `date()`. */
    private function now(): int
    {
        return mktime(12, 0, 0, 12, 14, 2026);
    }

    public function testDeletesOldLogsAndKeepsRecent(): void
    {
        $dir = $this->tempDir();

        foreach (['2026-11-01', '2026-12-01', '2026-12-10', '2026-12-14'] as $date) {
            file_put_contents($dir . '/log-' . $date . '.log', str_repeat('x', 10));
        }
        file_put_contents($dir . '/notes.txt', 'bukan log');

        try {
            // cutoff = 2026-11-30, jadi hanya log 2026-11-01 yang dihapus.
            $result = PruneLogs::prune($dir, 14, $this->now());

            $this->assertSame(['log-2026-11-01.log'], $result['deleted']);
            $this->assertSame(3, $result['kept']);
            $this->assertSame(10, $result['bytes']);
            $this->assertFileDoesNotExist($dir . '/log-2026-11-01.log');
            $this->assertFileExists($dir . '/log-2026-12-01.log');
            $this->assertFileExists($dir . '/notes.txt');
        } finally {
            $this->removeDir($dir);
        }
    }

    public function testPendingReportsWithoutDeleting(): void
    {
        $dir = $this->tempDir();
        file_put_contents($dir . '/log-2026-11-01.log', 'lama');

        try {
            $result = PruneLogs::pending($dir, 14, $this->now());

            $this->assertSame(['log-2026-11-01.log'], $result['deleted']);
            $this->assertFileExists($dir . '/log-2026-11-01.log');
        } finally {
            $this->removeDir($dir);
        }
    }

    public function testIgnoresFilesOutsideLogPattern(): void
    {
        $dir = $this->tempDir();
        file_put_contents($dir . '/log-terbaru.log', 'abaikan');
        file_put_contents($dir . '/other-2020-01-01.log', 'abaikan');

        try {
            $result = PruneLogs::prune($dir, 14, $this->now());

            $this->assertSame([], $result['deleted']);
            $this->assertFileExists($dir . '/log-terbaru.log');
            $this->assertFileExists($dir . '/other-2020-01-01.log');
        } finally {
            $this->removeDir($dir);
        }
    }

    private function tempDir(): string
    {
        $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'logs-prune-' . bin2hex(random_bytes(4));
        mkdir($dir, 0777, true);

        return $dir;
    }

    private function removeDir(string $dir): void
    {
        foreach (glob($dir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($dir);
    }
}
