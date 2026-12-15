<?php

namespace Tests\Unit;

use App\Libraries\DocsCheck;
use CodeIgniter\Test\CIUnitTestCase;

final class DocsCheckTest extends CIUnitTestCase
{
    public function testProjectDocumentationIsHealthy(): void
    {
        $this->assertSame([], (new DocsCheck())->problems());
    }

    public function testDetectsBrokenLinkAndMissingIndexEntry(): void
    {
        $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'docs-check-' . bin2hex(random_bytes(4));
        mkdir($dir, 0777, true);

        foreach (DocsCheck::REQUIRED as $required) {
            file_put_contents($dir . DIRECTORY_SEPARATOR . $required, '# ok');
        }
        file_put_contents($dir . DIRECTORY_SEPARATOR . '99-extra.md', '[rusak](tidak-ada.md)');

        try {
            $problems = (new DocsCheck($dir))->problems();

            $this->assertNotEmpty($problems);
            $this->assertContains('Tidak terdaftar di indeks: docs/99-extra.md', $problems);

            // Setelah didaftarkan, tautan rusak tetap terdeteksi.
            file_put_contents(
                $dir . DIRECTORY_SEPARATOR . '00-indeks.md',
                '[99-extra.md](99-extra.md)'
            );

            $problems = (new DocsCheck($dir))->problems();
            $this->assertContains('99-extra.md → tautan rusak: tidak-ada.md', $problems);
        } finally {
            foreach (glob($dir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($dir);
        }
    }

    public function testDetectsAndroidVersionMismatch(): void
    {
        $base = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'docs-check-version-' . bin2hex(random_bytes(4));
        $backend = $base . DIRECTORY_SEPARATOR . 'sisparGO';
        $docs = $backend . DIRECTORY_SEPARATOR . 'docs';
        $android = $base . DIRECTORY_SEPARATOR . 'sispargo-android';
        mkdir($docs, 0777, true);
        mkdir($backend . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Controllers', 0777, true);
        mkdir($android, 0777, true);

        $index = '';
        foreach (DocsCheck::REQUIRED as $required) {
            file_put_contents($docs . DIRECTORY_SEPARATOR . $required, '# ok');
            $index .= "[{$required}]({$required})\n";
        }
        file_put_contents($docs . DIRECTORY_SEPARATOR . '00-indeks.md', $index);
        file_put_contents($android . DIRECTORY_SEPARATOR . 'pubspec.yaml', "name: sispargo_jukir\nversion: 2.0.0+18\n");
        $appVersion = $backend . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Controllers' . DIRECTORY_SEPARATOR . 'AppVersion.php';
        file_put_contents($appVersion, "<?php\n// 'latest_version' => '2.0.0',\n// 'latest_version_code' => 17,\n");

        $cleanup = static function (string $path) use (&$cleanup): void {
            if (is_dir($path)) {
                foreach (scandir($path) ?: [] as $item) {
                    if ($item === '.' || $item === '..') {
                        continue;
                    }
                    $cleanup($path . DIRECTORY_SEPARATOR . $item);
                }
                @rmdir($path);
            } else {
                @unlink($path);
            }
        };

        try {
            $problems = (new DocsCheck($docs))->problems();
            $this->assertContains(
                'Versi Android tidak sinkron: pubspec.yaml 2.0.0+18 vs AppVersion.php 2.0.0+17',
                $problems
            );

            file_put_contents($appVersion, "<?php\n// 'latest_version' => '2.0.0',\n// 'latest_version_code' => 18,\n");
            $this->assertSame([], (new DocsCheck($docs))->problems());
        } finally {
            $cleanup($base);
        }
    }
}
