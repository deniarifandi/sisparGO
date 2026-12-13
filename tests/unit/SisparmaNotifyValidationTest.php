<?php

namespace Tests\Unit;

use App\Controllers\Sisparma;
use CodeIgniter\Test\CIUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;

/**
 * Characterization tests for VA notify payload validation.
 *
 * These lock in the P0 hardening behavior added on 2026-12-13: malformed or
 * dangerous payloads must be rejected before any database write happens.
 */
final class SisparmaNotifyValidationTest extends CIUnitTestCase
{
    private Sisparma $controller;
    private ReflectionMethod $validate;
    private ReflectionMethod $normalizeAmount;
    private ReflectionMethod $normalizeDate;

    protected function setUp(): void
    {
        parent::setUp();

        $this->controller = new Sisparma();

        $this->validate = new ReflectionMethod($this->controller, 'validateNotifyPayload');
        $this->validate->setAccessible(true);

        $this->normalizeAmount = new ReflectionMethod($this->controller, 'normalizeNotifyAmount');
        $this->normalizeAmount->setAccessible(true);

        $this->normalizeDate = new ReflectionMethod($this->controller, 'normalizeNotifyDate');
        $this->normalizeDate->setAccessible(true);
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

    public function testValidPayloadPassesValidation(): void
    {
        $this->assertNull($this->validate->invoke($this->controller, $this->validPayload()));
    }

    public function testScalarAmountAndDefaultCurrencyPass(): void
    {
        $payload = $this->validPayload();
        $payload['amount'] = 10000;

        $this->assertNull($this->validate->invoke($this->controller, $payload));
    }

    #[DataProvider('emptyFieldProvider')]
    public function testEmptyRequiredFieldIsRejected(string $field): void
    {
        $payload = $this->validPayload();
        $payload[$field] = '   ';

        $this->assertSame($field . ' is empty', $this->validate->invoke($this->controller, $payload));
    }

    public static function emptyFieldProvider(): array
    {
        return [
            'status' => ['latestTransactionStatus'],
            'description' => ['transactionStatusDesc'],
            'va' => ['virtualAccountNo'],
            'reference' => ['coreReferenceNo'],
            'date' => ['transactionDate'],
        ];
    }

    #[DataProvider('scalarFieldProvider')]
    public function testArrayValueIsRejectedForScalarFields(string $field): void
    {
        $payload = $this->validPayload();
        $payload[$field] = ['nested'];

        $this->assertSame($field . ' must be scalar', $this->validate->invoke($this->controller, $payload));
    }

    public static function scalarFieldProvider(): array
    {
        return [
            'status' => ['latestTransactionStatus'],
            'description' => ['transactionStatusDesc'],
            'va' => ['virtualAccountNo'],
            'reference' => ['coreReferenceNo'],
            'date' => ['transactionDate'],
        ];
    }

    public function testVirtualAccountMustBeDigits(): void
    {
        $payload = $this->validPayload();
        $payload['virtualAccountNo'] = '15088ABC';

        $this->assertSame('virtualAccountNo format invalid', $this->validate->invoke($this->controller, $payload));
    }

    public function testVirtualAccountTooShortIsRejected(): void
    {
        $payload = $this->validPayload();
        $payload['virtualAccountNo'] = '12345';

        $this->assertSame('virtualAccountNo format invalid', $this->validate->invoke($this->controller, $payload));
    }

    public function testCoreReferenceTooLongIsRejected(): void
    {
        $payload = $this->validPayload();
        $payload['coreReferenceNo'] = str_repeat('a', 251);

        $this->assertSame('coreReferenceNo too long', $this->validate->invoke($this->controller, $payload));
    }

    public function testInvalidDateIsRejected(): void
    {
        $payload = $this->validPayload();
        $payload['transactionDate'] = 'not-a-date';

        $this->assertSame('transactionDate invalid', $this->validate->invoke($this->controller, $payload));
    }

    public function testNegativeAmountIsRejected(): void
    {
        $payload = $this->validPayload();
        $payload['amount'] = -1;

        $this->assertSame('amount invalid', $this->validate->invoke($this->controller, $payload));
    }

    public function testNonNumericAmountIsRejected(): void
    {
        $payload = $this->validPayload();
        $payload['amount'] = 'seratus ribu';

        $this->assertSame('amount invalid', $this->validate->invoke($this->controller, $payload));
    }

    public function testInvalidCurrencyIsRejected(): void
    {
        $payload = $this->validPayload();
        $payload['amount'] = ['value' => '10000', 'currency' => 'RUPIAH'];

        $this->assertSame('currency invalid', $this->validate->invoke($this->controller, $payload));
    }

    #[DataProvider('amountProvider')]
    public function testAmountIsNormalizedWithoutTrailingDecimals($input, string $expected): void
    {
        $this->assertSame($expected, $this->normalizeAmount->invoke($this->controller, $input));
    }

    public static function amountProvider(): array
    {
        return [
            'integer' => [10000, '10000'],
            'float whole' => [10000.0, '10000'],
            'decimal' => [10000.5, '10000.50'],
            'string decimal' => ['2500.00', '2500'],
            'array value' => [['value' => '2500.00', 'currency' => 'IDR'], '2500'],
        ];
    }

    public function testTransactionDateIsNormalizedToMysqlDatetime(): void
    {
        $normalized = $this->normalizeDate->invoke($this->controller, '2026-09-02T10:00:00+07:00');

        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $normalized);
        $this->assertStringStartsWith('2026-09-02', $normalized);
    }
}
