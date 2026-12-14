<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Hapus berkas log harian yang lebih tua dari batas retensi.
 *
 * Log webhook VA berisi data transaksi, jadi retensi harus dibatasi.
 * Nama berkas mengikuti pola CI4: log-YYYY-MM-DD.log.
 */
class PruneLogs extends BaseCommand
{
    protected $group       = 'Maintenance';
    protected $name        = 'logs:prune';
    protected $description = 'Hapus berkas log harian yang lebih tua dari batas retensi.';
    protected $usage       = 'logs:prune [--days 14] [--dry-run]';
    protected $options     = [
        '--days'    => 'Retensi dalam hari (default 14).',
        '--dry-run' => 'Tampilkan berkas yang akan dihapus tanpa menghapus.',
    ];

    public function run(array $params)
    {
        $days   = (int) (CLI::getOption('days') ?: 14);
        $dryRun = (bool) CLI::getOption('dry-run');

        if ($days < 1) {
            CLI::error('--days minimal 1.');
            return EXIT_ERROR;
        }

        $dir = WRITEPATH . 'logs';

        if (!is_dir($dir)) {
            CLI::write('Folder log tidak ada: ' . $dir, 'yellow');
            return EXIT_SUCCESS;
        }

        $result = $dryRun
            ? self::pending($dir, $days)
            : self::prune($dir, $days);

        foreach ($result['deleted'] as $file) {
            CLI::write(($dryRun ? '[dry-run] akan dihapus: ' : 'dihapus: ') . $file, 'yellow');
        }

        CLI::write(sprintf(
            '%s %d berkas, %d dipertahankan, %.1f KB.',
            $dryRun ? 'Kandidat' : 'Selesai.',
            count($result['deleted']),
            $result['kept'],
            $result['bytes'] / 1024
        ), 'green');

        return EXIT_SUCCESS;
    }

    /**
     * @return array{deleted: string[], kept: int, bytes: int}
     */
    public static function prune(string $dir, int $days, ?int $now = null): array
    {
        return self::collect($dir, $days, $now, true);
    }

    /**
     * @return array{deleted: string[], kept: int, bytes: int}
     */
    public static function pending(string $dir, int $days, ?int $now = null): array
    {
        return self::collect($dir, $days, $now, false);
    }

    /**
     * @return array{deleted: string[], kept: int, bytes: int}
     */
    private static function collect(string $dir, int $days, ?int $now, bool $delete): array
    {
        $now ??= time();
        $cutoff = date('Y-m-d', $now - $days * 86400);

        $deleted = [];
        $kept    = 0;
        $bytes   = 0;

        foreach (glob(rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . 'log-*.log') ?: [] as $path) {
            if (!preg_match('/log-(\d{4}-\d{2}-\d{2})\.log$/', basename($path), $match)) {
                continue;
            }

            if ($match[1] >= $cutoff) {
                $kept++;
                continue;
            }

            $size = (int) @filesize($path);
            if ($delete && !@unlink($path)) {
                continue;
            }

            $deleted[] = basename($path);
            $bytes += $size;
        }

        return ['deleted' => $deleted, 'kept' => $kept, 'bytes' => $bytes];
    }
}
