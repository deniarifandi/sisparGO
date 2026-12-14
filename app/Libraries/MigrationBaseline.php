<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Helper untuk "baseline" migrasi: mencatat migrasi yang efeknya sudah ada
 * di database (mis. hasil restore dump server) tanpa menjalankannya ulang.
 */
final class MigrationBaseline
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public function hasTable(): bool
    {
        return $this->db->tableExists('migrations');
    }

    /**
     * Migrasi di disk yang belum tercatat di tabel `migrations`.
     *
     * @return list<array{version:string, class:string}>
     */
    public function pending(): array
    {
        $applied = $this->hasTable()
            ? array_flip(array_map('strval', array_column(
                $this->db->table('migrations')->select('version')->get()->getResultArray(),
                'version'
            )))
            : [];

        $pending = [];

        foreach ($this->migrationFiles() as $file) {
            $parsed = self::parseFilename(basename($file));

            if ($parsed === null || isset($applied[$parsed['version']])) {
                continue;
            }

            $pending[$parsed['version']] = $parsed;
        }

        ksort($pending);

        return array_values($pending);
    }

    /**
     * Catat versi sebagai sudah dijalankan. Idempotent: versi yang sudah ada
     * dilewati.
     *
     * @param list<string> $versions
     * @return int jumlah baris yang dicatat
     */
    public function markApplied(array $versions): int
    {
        if (!$this->hasTable() || $versions === []) {
            return 0;
        }

        $known = array_map(static fn (array $row): string => (string) $row['version'], $this->pending());
        $toInsert = array_values(array_intersect($versions, $known));

        if ($toInsert === []) {
            return 0;
        }

        $batch = (int) ($this->db->table('migrations')->selectMax('batch')->get()->getRowArray()['batch'] ?? 0) + 1;
        $now = time();
        $rows = [];

        foreach ($this->pending() as $migration) {
            if (in_array($migration['version'], $toInsert, true)) {
                $rows[] = [
                    'version' => $migration['version'],
                    'class' => $migration['class'],
                    'group' => 'default',
                    'namespace' => 'App',
                    'time' => $now,
                    'batch' => $batch,
                ];
            }
        }

        if ($rows === []) {
            return 0;
        }

        $this->db->table('migrations')->insertBatch($rows);

        return count($rows);
    }

    /**
     * @return list<string>
     */
    public function migrationFiles(): array
    {
        return glob(APPPATH . 'Database/Migrations/*.php') ?: [];
    }

    /**
     * @return array{version:string, class:string}|null
     */
    public static function parseFilename(string $filename): ?array
    {
        if (!preg_match('/^(\d{4}-\d{2}-\d{2}-\d{6})_(.+)\.php$/', $filename, $m)) {
            return null;
        }

        return [
            'version' => $m[1],
            'class' => 'App\\Database\\Migrations\\' . $m[2],
        ];
    }
}
