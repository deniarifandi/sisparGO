<?php

namespace Tests\Feature;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Kontrak respons error POST /api/upload/{jenis}: amplop ADR-008
 * {status: false, message, errors}. Jalur yang diuji tidak menyentuh DB.
 */
final class KtaUploadContractTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private function json($result, int $status): array
    {
        $result->assertStatus($status);

        return json_decode($result->getJSON(), true, 512, JSON_THROW_ON_ERROR);
    }

    public function testUnknownTypeUsesBooleanStatusAndMessage(): void
    {
        $json = $this->json($this->post('api/upload/tidak-dikenal'), 400);

        $this->assertFalse($json['status']);
        $this->assertSame('Invalid upload type', $json['message']);
        $this->assertArrayHasKey('errors', $json);
        $this->assertIsBool($json['status']);
    }

    public function testMissingIdReportsFieldError(): void
    {
        $json = $this->json($this->post('api/upload/foto_ktp', []), 400);

        $this->assertFalse($json['status']);
        $this->assertSame('ID wajib', $json['message']);
        $this->assertSame(['id' => 'ID wajib'], $json['errors']);
    }
}
