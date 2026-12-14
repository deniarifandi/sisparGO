<?php

namespace App\Commands;

use App\Libraries\ProjectBrief;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Konteks ringkas untuk sesi AI baru: versi, route, test, migrasi, feature flag.
 */
class AiBrief extends BaseCommand
{
    protected $group       = 'AI';
    protected $name        = 'ai:brief';
    protected $description = 'Cetak ringkasan kondisi proyek untuk memulai sesi AI.';
    protected $usage       = 'ai:brief';

    public function run(array $params)
    {
        $brief = new ProjectBrief();
        $flags = $brief->flags();
        $pending = $brief->pendingMigrations();

        $rows = [
            ['Proyek', 'sisparGO — Dishub Kota Bogor'],
            ['Lingkungan', (string) (ENVIRONMENT ?? '-')],
            ['PHP / CI', PHP_VERSION . ' / ' . \CodeIgniter\CodeIgniter::CI_VERSION],
            ['Route terdaftar', (string) $brief->routeCount()],
            ['Test', $brief->testFileCount() . ' berkas, ' . ProjectBrief::testMethodCount() . ' method (data provider menambah kasus)'],
            ['Migrasi tertunda', $pending === null ? 'tidak diketahui (DB?)' : (string) $pending],
            ['Flag import', $flags['import'] ? 'aktif' : 'nonaktif'],
            ['Flag bank', $flags['bank'] ? 'aktif' : 'nonaktif'],
        ];

        CLI::table($rows, ['Konteks', 'Nilai']);
        CLI::newLine();
        CLI::write('Status & pekerjaan terbuka : docs/12-status.md', 'green');
        CLI::write('Keputusan yang sudah final  : docs/99-decisions.md', 'green');
        CLI::write('Alur kerja wajib            : docs/11-ai-workflow.md', 'green');

        return EXIT_SUCCESS;
    }
}
