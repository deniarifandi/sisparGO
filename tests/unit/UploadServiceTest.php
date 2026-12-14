<?php

namespace Tests\Unit;

use App\Services\UploadService;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Nama berkas unggahan harus mengikuti MIME hasil deteksi isi, bukan
 * ekstensi kiriman klien.
 */
final class UploadServiceTest extends CIUnitTestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    public function testExtensionForMimeMapsKnownTypes(): void
    {
        $this->assertSame('jpg', UploadService::extensionForMime('image/jpeg'));
        $this->assertSame('jpg', UploadService::extensionForMime('IMAGE/JPEG'));
        $this->assertSame('png', UploadService::extensionForMime('image/png'));
        $this->assertSame('webp', UploadService::extensionForMime('image/webp'));
        $this->assertSame('pdf', UploadService::extensionForMime('application/pdf'));
    }

    public function testExtensionForMimeRejectsUnknownTypes(): void
    {
        $this->assertNull(UploadService::extensionForMime('text/x-php'));
        $this->assertNull(UploadService::extensionForMime('application/octet-stream'));
        $this->assertNull(UploadService::extensionForMime(null));
    }

    public function testSafeNameUsesContentNotClientExtension(): void
    {
        $path = $this->tempFile(base64_decode(self::PNG, true));

        try {
            // Klien mengaku berkas PHP; isinya PNG.
            $name = UploadService::safeName(new UploadedFile($path, 'foto.php', 'application/x-php'));

            $this->assertNotNull($name);
            $this->assertStringEndsWith('.png', $name);
            $this->assertStringNotContainsString('.php', $name);
        } finally {
            @unlink($path);
        }
    }

    public function testSafeNameRejectsPhpContent(): void
    {
        $path = $this->tempFile('<?php echo "x";');

        try {
            // Klien mengaku JPG; isinya skrip PHP.
            $this->assertNull(UploadService::safeName(new UploadedFile($path, 'foto.jpg', 'image/jpeg')));
        } finally {
            @unlink($path);
        }
    }

    private function tempFile(string $contents): string
    {
        $path = tempnam(sys_get_temp_dir(), 'upload-test-');
        file_put_contents($path, $contents);

        return $path;
    }
}
