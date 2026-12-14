<?php

namespace App\Commands;

use App\Libraries\MigrationBaseline;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Mencatat migrasi yang efeknya sudah ada di database tanpa menjalankannya.
 *
 * Dipakai saat database berasal dari dump: skema sudah lengkap tetapi tabel
 * `migrations` belum mencatat versi-versinya sehingga `spark migrate` gagal
 * dengan "Duplicate column/Table already exists".
 */
class BaselineMigrations extends BaseCommand
{
    protected $group       = 'Database';
    protected $name        = 'migrate:baseline';
    protected $description = 'Tandai migrasi yang sudah tercakup dump sebagai sudah dijalankan (tanpa eksekusi).';
    protected $usage       = 'migrate:baseline [--dry-run] [--force] [--exclude=versi1,versi2]';

    protected $options = [
        'dry-run' => 'Tampilkan migrasi yang akan dicatat, tanpa menulis apa pun.',
        'force'   => 'Lewati konfirmasi.',
        'exclude' => 'Daftar versi yang TIDAK di-baseline, dipisah koma.',
    ];

    /** Migrasi yang mengubah data; jangan dijalankan ulang. */
    private const DATA_MIGRATIONS = [
        '2026-10-19-000009' => 'HashLegacyDefaultPasswords (hash password legacy)',
        '2026-10-24-000001' => 'AddAdminUtamaRole (menggeser role 2->3, 3->4)',
        '2026-10-27-000001' => 'AdaptLegalDocumentsToSispargo (menulis ulang teks legal)',
    ];

    public function run(array $params)
    {
        $db       = db_connect();
        $baseline = new MigrationBaseline($db);

        if (!$baseline->hasTable()) {
            CLI::error('Tabel migrations belum ada. Jalankan `php spark migrate` pada database kosong lebih dulu.');

            return EXIT_ERROR;
        }

        $pending = $baseline->pending();

        if ($pending === []) {
            CLI::write('Tidak ada migrasi tertunda. Tidak ada yang perlu di-baseline.', 'green');

            return EXIT_SUCCESS;
        }

        // Jangan baseline pembuatan tabel yang memang belum ada.
        if (in_array('2026-12-14-000001', array_column($pending, 'version'), true)
            && !$db->tableExists('api_tokens')) {
            $pending = array_values(array_filter(
                $pending,
                static fn (array $m): bool => $m['version'] !== '2026-12-14-000001'
            ));
            CLI::write('Tabel api_tokens belum ada; CreateApiTokens dibiarkan agar dibuat oleh `php spark migrate`.', 'yellow');
        }

        $excluded = array_filter(array_map('trim', explode(',', (string) CLI::getOption('exclude'))));
        $pending  = array_values(array_filter(
            $pending,
            static fn (array $m): bool => !in_array($m['version'], $excluded, true)
        ));

        if ($pending === []) {
            CLI::write('Semua migrasi tertunda dikecualikan.', 'yellow');

            return EXIT_SUCCESS;
        }

        CLI::write('Migrasi tertunda (akan dicatat tanpa dijalankan):', 'yellow');
        CLI::table(
            array_map(static fn (array $m): array => [$m['version'], $m['class']], $pending),
            ['Versi', 'Kelas']
        );

        $dataPending = array_filter(
            $pending,
            static fn (array $m): bool => isset(self::DATA_MIGRATIONS[$m['version']])
        );

        if ($dataPending !== []) {
            CLI::newLine();
            CLI::write('Perhatian: migrasi berikut mengubah DATA. Baseline hanya aman bila efeknya sudah ada:', 'yellow');
            foreach ($dataPending as $migration) {
                CLI::write('  - ' . $migration['version'] . ': ' . self::DATA_MIGRATIONS[$migration['version']]);
            }
        }

        if (CLI::getOption('dry-run')) {
            CLI::newLine();
            CLI::write('Dry run: tidak ada yang ditulis.', 'green');

            return EXIT_SUCCESS;
        }

        if (!CLI::getOption('force')) {
            $answer = CLI::prompt('Catat ' . count($pending) . ' migrasi sebagai sudah dijalankan?', ['y', 'n']);
            if (strtolower((string) $answer) !== 'y') {
                CLI::write('Dibatalkan.', 'yellow');

                return EXIT_SUCCESS;
            }
        }

        $count = $baseline->markApplied(array_column($pending, 'version'));

        CLI::write('Dicatat: ' . $count . ' migrasi.', 'green');
        CLI::write('Lanjutkan dengan `php spark migrate` untuk menjalankan sisanya.', 'green');

        return EXIT_SUCCESS;
    }
}
