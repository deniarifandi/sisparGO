<?php

namespace App\Libraries;

/**
 * Menjalankan `spark` dari proses PHP web (mis. setelah git pull).
 *
 * Perintah dibentuk dari PHP binary + path spark; tidak ada input request
 * yang masuk ke string perintah selain argumen tetap dari pemanggil.
 */
final class SparkRunner
{
    public static function binary(): string
    {
        // PHP_BINARY menunjuk executable sebenarnya (CLI/fpm). Di bawah Apache
        // mod_php nilainya bisa berupa httpd, jadi diperiksa dulu.
        if (PHP_BINARY !== '' && is_file(PHP_BINARY)
            && preg_match('/^php(\.exe)?$/i', basename(PHP_BINARY)) === 1) {
            return PHP_BINARY;
        }

        $name = DIRECTORY_SEPARATOR === '\\' ? 'php.exe' : 'php';

        foreach ([
            PHP_BINDIR . DIRECTORY_SEPARATOR . $name,
            '/usr/bin/php',
            '/usr/local/bin/php',
        ] as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return 'php';
    }

    public static function command(string $arguments = ''): string
    {
        $command = escapeshellarg(self::binary())
            . ' ' . escapeshellarg(ROOTPATH . 'spark');

        $arguments = trim($arguments);
        if ($arguments !== '') {
            $command .= ' ' . $arguments;
        }

        return $command;
    }

    /**
     * @return array{exitCode:int, text:string}
     */
    public function run(string $arguments = ''): array
    {
        if (!function_exists('proc_open')) {
            return ['exitCode' => 1, 'text' => 'PHP proc_open dinonaktifkan.'];
        }

        $pipes   = [];
        $process = \proc_open(self::command($arguments), [
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ], $pipes, ROOTPATH);

        if (!is_resource($process)) {
            return ['exitCode' => 1, 'text' => 'Perintah spark tidak dapat dijalankan oleh PHP.'];
        }

        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = \proc_close($process);

        return ['exitCode' => $exitCode, 'text' => trim($stdout . PHP_EOL . $stderr)];
    }
}
