<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Pemeriksaan token Bearer mobile (tabel `api_tokens`).
 *
 * Token dibuat oleh Home::loginApp sebagai bin2hex(random_bytes(32))
 * (64 karakter hex) dan dirotasi setiap login. Token yang tidak cocok dengan
 * pola ini akan ditolak App\Filters\AuthToken (401).
 */
final class ApiTokenAudit
{
    public const TOKEN_PATTERN = '/^[A-Za-z0-9._~+\/=-]{16,255}$/';

    public const STALE_DAYS = 90;

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public static function isValidToken(?string $token): bool
    {
        return is_string($token) && preg_match(self::TOKEN_PATTERN, $token) === 1;
    }

    /**
     * @return array{
     *   total:int, valid:int, invalid:list<array>, duplicates:list<array>,
     *   orphans:list<array>, stale:list<array>
     * }
     */
    public function report(int $staleDays = self::STALE_DAYS): array
    {
        $rows = $this->db->table('api_tokens')
            ->select('id, user_id, token, created_at')
            ->get()
            ->getResultArray();

        $memberIds = array_flip(array_map(
            'intval',
            array_column(
                $this->db->table('dishub_anggota')->select('anggota_id')->get()->getResultArray(),
                'anggota_id'
            )
        ));

        $invalid = $duplicates = $orphans = $stale = $seen = [];
        $valid = 0;
        $cutoff = time() - ($staleDays * 86400);

        foreach ($rows as $row) {
            $token = (string) ($row['token'] ?? '');

            if (!self::isValidToken($token)) {
                $invalid[] = $this->summaryRow($row);
            } else {
                $valid++;
            }

            if ($token !== '') {
                $seen[$token] = ($seen[$token] ?? 0) + 1;
            }

            if (!isset($memberIds[(int) $row['user_id']])) {
                $orphans[] = $this->summaryRow($row);
            }

            $createdAt = $row['created_at'] ?? null;
            if ($createdAt !== null && strtotime((string) $createdAt) < $cutoff) {
                $stale[] = $this->summaryRow($row);
            }
        }

        foreach ($seen as $token => $count) {
            if ($count > 1) {
                $duplicates[] = ['token_awal' => substr((string) $token, 0, 8) . '...', 'jumlah' => $count];
            }
        }

        return [
            'total' => count($rows),
            'valid' => $valid,
            'invalid' => $invalid,
            'duplicates' => $duplicates,
            'orphans' => $orphans,
            'stale' => $stale,
        ];
    }

    /**
     * @return list<int>
     */
    public function invalidIds(array $report): array
    {
        return array_column($report['invalid'], 'id');
    }

    /**
     * @return list<int>
     */
    public function orphanIds(array $report): array
    {
        return array_column($report['orphans'], 'id');
    }

    /**
     * Hapus token tidak valid dan token tanpa anggota. Pengguna terkait akan
     * menerima token baru saat login berikutnya.
     *
     * @return int jumlah baris terhapus
     */
    public function prune(array $report): int
    {
        $ids = array_values(array_unique(array_merge(
            $this->invalidIds($report),
            $this->orphanIds($report)
        )));

        if ($ids === []) {
            return 0;
        }

        $this->db->table('api_tokens')->whereIn('id', $ids)->delete();

        return $this->db->affectedRows();
    }

    /**
     * Data yang aman ditampilkan: token dipotong, tidak pernah utuh.
     */
    private function summaryRow(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'user_id' => (int) $row['user_id'],
            'token' => substr((string) ($row['token'] ?? ''), 0, 8) . '...',
            'panjang' => strlen((string) ($row['token'] ?? '')),
            'created_at' => $row['created_at'] ?? '-',
        ];
    }
}
