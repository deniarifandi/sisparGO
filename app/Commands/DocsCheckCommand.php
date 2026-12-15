<?php

namespace App\Commands;

use App\Libraries\DocsCheck;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Memeriksa kesehatan dokumentasi: berkas wajib, indeks, tautan relatif, dan
 * sinkronisasi versi Android bila repo tetangga tersedia.
 * Dipakai juga oleh CI agar dokumen tidak diam-diam rusak.
 */
class DocsCheckCommand extends BaseCommand
{
    protected $group       = 'Documentation';
    protected $name        = 'docs:check';
    protected $description = 'Periksa berkas wajib docs/, keterdaftaran di indeks, dan tautan relatif.';
    protected $usage       = 'docs:check';

    public function run(array $params)
    {
        $problems = (new DocsCheck())->problems();

        if ($problems === []) {
            CLI::write('Dokumentasi OK: berkas wajib ada, terdaftar, dan tautan valid.', 'green');

            return EXIT_SUCCESS;
        }

        CLI::write('Ditemukan ' . count($problems) . ' masalah dokumentasi:', 'red');
        foreach ($problems as $problem) {
            CLI::write('  - ' . $problem, 'yellow');
        }

        return EXIT_ERROR;
    }
}
