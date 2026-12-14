<?php

namespace App\Libraries;

/**
 * Ringkasan kondisi proyek untuk sesi AI baru (dipakai `php spark ai:brief`).
 */
final class ProjectBrief
{
    public static function testMethodCount(): int
    {
        $count = 0;

        foreach (self::testFiles() as $file) {
            $content = (string) @file_get_contents($file);
            $count += preg_match_all('/function\s+test\w*\s*\(/i', $content);
        }

        return $count;
    }

    public static function testFileCount(): int
    {
        return count(self::testFiles());
    }

    /**
     * @return list<string>
     */
    public static function testFiles(): array
    {
        $files = [];

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(ROOTPATH . 'tests', \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), 'Test.php')) {
                $files[] = $file->getPathname();
            }
        }

        sort($files);

        return $files;
    }

    public function routeCount(): int
    {
        $routes = service('routes');
        $routes->loadRoutes();

        $count = 0;
        foreach (['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'] as $verb) {
            $count += count($routes->getRoutes($verb));
        }

        return $count;
    }

    public function pendingMigrations(): ?int
    {
        try {
            $baseline = new MigrationBaseline();

            return $baseline->hasTable() ? count($baseline->pending()) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array{import:bool, bank:bool}
     */
    public function flags(): array
    {
        return [
            'import' => (bool) config('Features')->importEnabled,
            'bank' => (bool) config('BankJatim')->enabled,
        ];
    }
}
