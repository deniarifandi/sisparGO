<?php

namespace Tests\Feature;

use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\DatabaseTestCase;

/**
 * DB-backed characterization for the Bank Jatim VA notify happy path.
 *
 * Uses the sanitised SQLite fixture database; signature verification is in
 * transition mode (secret empty) so only payload -> storage behaviour is locked.
 */
final class WebhookNotifyDbTest extends DatabaseTestCase
{
    use FeatureTestTrait;

    private const PATH = 'api/v1.0/transfer-va/va-notify';

    public function testValidPayloadIsStoredInTransaksi(): void
    {
        $result = $this->withBody(json_encode($this->payload()))->post(self::PATH);

        $result->assertStatus(200);
        $result->assertJSONFragment(['responseCode' => '2000000']);

        $row = $this->db->table('transaksi')
            ->where('coreReferenceNo', 'FT260902ABCD1234')
            ->get()->getRowArray();

        $this->assertNotNull($row);
        $this->assertSame('1508801234567890', $row['transaksi_va']);
        $this->assertSame('FT260902ABCD1234', $row['coreReferenceNo']);
        $this->assertSame('10000', (string) $row['transaksi_nominal']);
        $this->assertSame('2026-09-02 10:00:00', $row['transaksi_tanggal']);
        $this->assertSame(0, $this->db->table('dump_transaksi')->countAllResults());
    }

    public function testDuplicateReferenceOnSameDateIsWrittenToDump(): void
    {
        $body = json_encode($this->payload());

        $this->withBody($body)->post(self::PATH)->assertStatus(200);
        $this->withBody($body)->post(self::PATH)->assertStatus(200);

        $this->assertSame(1, $this->db->table('transaksi')->where('coreReferenceNo', 'FT260902ABCD1234')->countAllResults());
        $this->assertSame(1, $this->db->table('dump_transaksi')->where('coreReferenceNo', 'FT260902ABCD1234')->countAllResults());

        $dump = $this->db->table('dump_transaksi')->where('coreReferenceNo', 'FT260902ABCD1234')->get()->getRowArray();
        $this->assertSame('FT260902ABCD1234', $dump['coreReferenceNo']);
    }

    public function testSameReferenceOnDifferentDateIsStoredAgain(): void
    {
        $first = $this->payload();
        $second = $this->payload();
        $second['transactionDate'] = '2026-09-03T10:00:00+07:00';

        $this->withBody(json_encode($first))->post(self::PATH)->assertStatus(200);
        $this->withBody(json_encode($second))->post(self::PATH)->assertStatus(200);

        $this->assertSame(2, $this->db->table('transaksi')->where('coreReferenceNo', 'FT260902ABCD1234')->countAllResults());
        $this->assertSame(0, $this->db->table('dump_transaksi')->countAllResults());
    }

    private function payload(): array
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
