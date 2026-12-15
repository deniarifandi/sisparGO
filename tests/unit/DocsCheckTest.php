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

}
