<?php

namespace Tests\Feature;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Characterization tests for Bank Jatim VA notify webhook validation.
 *
 * Only invalid payloads are exercised over HTTP: they are rejected before any
 * database connection is used, so these tests are safe to run without fixtures.
 * Valid shape/value handling is covered by the unit test.
 */
final class WebhookNotifyTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private const PATH = 'api/v1.0/transfer-va/va-notify';
    private const SECRET = 'test-webhook-secret';

    protected function setUp(): void
    {
        parent::setUp();

        $config = config('BankJatim');
        $config->enabled = true;
        $config->webhookSecret = self::SECRET;
    }

    protected function tearDown(): void
    {
        $config = config('BankJatim');
        $config->enabled = false;
        $config->webhookSecret = '';

        parent::tearDown();
    }

    public function testDisabledIntegrationIsRejected(): void
    {
        $config = config('BankJatim');
        $config->enabled = false;

        $result = $this->postRaw(json_encode($this->validPayload()));

        $result->assertStatus(503);
        $result->assertJSONFragment(['responseCode' => '5030000']);
    }

    private function postRaw(string $body)
    {
        return $this->withBody($body)->post(self::PATH);
    }

    public function testMalformedJsonIsRejected(): void
    {
        $result = $this->postRaw('not-json-at-all');

        $result->assertStatus(400);
        $result->assertJSONFragment(['responseCode' => '4000002']);
    }

    public function testEmptyJsonArrayIsRejected(): void
    {
        $result = $this->postRaw('[]');

        $result->assertStatus(400);
        $result->assertJSONFragment(['responseCode' => '4000002']);
    }

    #[DataProvider('missingFieldProvider')]
    public function testMissingRequiredFieldIsRejected(string $field): void
    {
        $payload = $this->validPayload();
        unset($payload[$field]);

        $result = $this->postRaw(json_encode($payload));

        $result->assertStatus(400);
        $result->assertJSONFragment(['responseCode' => '4000002']);
    }

    public static function missingFieldProvider(): array
    {
        return [
            'status' => ['latestTransactionStatus'],
            'description' => ['transactionStatusDesc'],
            'va' => ['virtualAccountNo'],
            'amount' => ['amount'],
            'reference' => ['coreReferenceNo'],
            'date' => ['transactionDate'],
        ];
    }

    public function testInvalidVirtualAccountIsRejected(): void
    {
        $payload = $this->validPayload();
        $payload['virtualAccountNo'] = '12ab';

        $result = $this->postRaw(json_encode($payload));

        $result->assertStatus(400);
        $result->assertJSONFragment(['responseCode' => '4000002']);
    }

    public function testEmptyCoreReferenceIsRejected(): void
    {
        $payload = $this->validPayload();
        $payload['coreReferenceNo'] = '';

        $result = $this->postRaw(json_encode($payload));

        $result->assertStatus(400);
    }

    public function testInvalidTransactionDateIsRejected(): void
    {
        $payload = $this->validPayload();
        $payload['transactionDate'] = 'bad-date';

        $result = $this->postRaw(json_encode($payload));

        $result->assertStatus(400);
    }

    public function testNegativeAmountIsRejected(): void
    {
        $payload = $this->validPayload();
        $payload['amount'] = -500;

        $result = $this->postRaw(json_encode($payload));

        $result->assertStatus(400);
    }

    public function testInvalidCurrencyIsRejected(): void
    {
        $payload = $this->validPayload();
        $payload['amount'] = ['value' => '10000', 'currency' => 'RUPIAH'];

        $result = $this->postRaw(json_encode($payload));

        $result->assertStatus(400);
    }

    private function validPayload(): array
    {
        return [
            'latestTransactionStatus' => '00',
            'transactionStatusDesc' => 'Success',
            'virtualAccountNo' => '1508801234567890',
            'amount' => ['value' => '10000.00', 'currency' => 'IDR'],
            'coreReferenceNo' => 'FT260902ABCD1234',
            'transactionDate' => '2026-09-02T10:00:00+07:00',
        ];
    }
}
