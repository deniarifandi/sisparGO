<?php

namespace App\Commands;

use App\Libraries\ApiTokenAudit;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Memeriksa tabel `api_tokens` tanpa menampilkan token utuh.
 *
 * Contoh:
 *   php spark security:api-tokens
 *   php spark security:api-tokens --prune
 */
class CheckApiTokens extends BaseCommand
{
    protected $group       = 'Security';
    protected $name        = 'security:api-tokens';
    protected $description = 'Periksa format dan konsistensi token API mobile (api_tokens).';
    protected $usage       = 'security:api-tokens [--prune]';

    protected $options = [
        'prune' => 'Hapus token tidak valid dan token tanpa anggota (pengguna harus login ulang).',
    ];

    public function run(array $params)
    {
        $db = db_connect();

        if (!$db->tableExists('api_tokens')) {
            CLI::error('Tabel api_tokens tidak ditemukan. Jalankan: php spark migrate');

            return EXIT_ERROR;
        }

        $audit  = new ApiTokenAudit($db);
        $report = $audit->report();

        CLI::write('Ringkasan api_tokens', 'yellow');
        CLI::table([
            ['total', $report['total']],
            ['format valid', $report['valid']],
            ['format tidak valid', count($report['invalid'])],
            ['token ganda', count($report['duplicates'])],
            ['user_id tanpa anggota', count($report['orphans'])],
            ['lebih dari ' . ApiTokenAudit::STALE_DAYS . ' hari', count($report['stale'])],
        ], ['Metrik', 'Jumlah']);

        $this->printRows('Token tidak valid (akan ditolak 401)', $report['invalid']);
        $this->printRows('Token tanpa anggota', $report['orphans']);

        if ($report['duplicates'] !== []) {
            CLI::newLine();
            CLI::write('Token ganda (tidak dihapus otomatis):', 'yellow');
            CLI::table($report['duplicates'], ['token_awal', 'jumlah']);
        }

        if ($report['stale'] !== []) {
            CLI::newLine();
            CLI::write('Token lama (> ' . ApiTokenAudit::STALE_DAYS . ' hari, rotasi terjadi tiap login):', 'yellow');
            CLI::table($report['stale'], ['id', 'user_id', 'token', 'panjang', 'created_at']);
        }

        if (CLI::getOption('prune')) {
            $deleted = $audit->prune($report);
            CLI::newLine();
            CLI::write('Dihapus: ' . $deleted . ' baris. Pengguna terkait harus login ulang.', 'green');
        } elseif ($report['invalid'] !== [] || $report['orphans'] !== []) {
            CLI::newLine();
            CLI::write('Jalankan ulang dengan --prune untuk menghapus token tidak valid/tanpa anggota.', 'yellow');
        }

        return EXIT_SUCCESS;
    }

    private function printRows(string $title, array $rows): void
    {
        if ($rows === []) {
            return;
        }

        CLI::newLine();
        CLI::write($title . ':', 'yellow');
        CLI::table($rows, ['id', 'user_id', 'token', 'panjang', 'created_at']);
    }
}
