<?php

namespace App\Libraries;

/**
 * Pemeriksaan ringan kesehatan folder docs/:
 * - berkas wajib ada,
 * - setiap dokumen terdaftar di indeks,
 * - tautan relatif menunjuk berkas yang benar-benar ada,
 * - versi Android di pubspec.yaml sama dengan AppVersion.php bila repo tersedia.
 */
final class DocsCheck
{
    public const REQUIRED = [
        '00-project-map.md',
        '00-indeks.md',
        '11-ai-workflow.md',
        '06-api.md',
        '07-security.md',
    ];

    private string $docsDir;

    public function __construct(?string $docsDir = null)
    {
        $this->docsDir = rtrim($docsDir ?? ROOTPATH . 'docs', '/\\');
    }

    /**
     * @return list<string>
     */
    public function problems(): array
    {
        if (!is_dir($this->docsDir)) {
            return ['Folder docs/ tidak ditemukan: ' . $this->docsDir];
        }

        $problems = [];
        $files = glob($this->docsDir . DIRECTORY_SEPARATOR . '*.md') ?: [];
        $names = array_map('basename', $files);

        foreach (self::REQUIRED as $required) {
            if (!in_array($required, $names, true)) {
                $problems[] = 'Dokumen wajib hilang: docs/' . $required;
            }
        }

        $index = @file_get_contents($this->docsDir . DIRECTORY_SEPARATOR . '00-indeks.md');

        if ($index === false) {
            $problems[] = 'Tidak dapat membaca docs/00-indeks.md';
        } else {
            foreach ($names as $name) {
                if ($name === '00-indeks.md') {
                    continue;
                }
                if (!str_contains($index, '(' . $name . ')')) {
                    $problems[] = 'Tidak terdaftar di indeks: docs/' . $name;
                }
            }
        }

        foreach ($files as $file) {
            foreach ($this->links($file) as $link) {
                if ($this->isExternalOrAnchor($link)) {
                    continue;
                }

                $target = $this->resolve($link, dirname($file));
                if ($target === null || !is_file($target)) {
                    $problems[] = basename($file) . ' → tautan rusak: ' . $link;
                }
            }
        }

        $problems = array_merge($problems, $this->mobileVersionProblems());

        return array_values(array_unique($problems));
    }

    /**
     * Cek sinkronisasi versi Android <-> manifest AppVersion bila repo Android
     * tersedia di folder tetangga (dilewati di CI yang hanya checkout backend).
     *
     * @return list<string>
     */
    private function mobileVersionProblems(): array
    {
        $backendRoot = dirname($this->docsDir);
        $appVersionFile = $backendRoot . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Controllers' . DIRECTORY_SEPARATOR . 'AppVersion.php';
        $pubspecFile = dirname($backendRoot) . DIRECTORY_SEPARATOR . 'sispargo-android' . DIRECTORY_SEPARATOR . 'pubspec.yaml';

        if (!is_file($appVersionFile) || !is_file($pubspecFile)) {
            return [];
        }

        $pubspec = (string) @file_get_contents($pubspecFile);
        $appVersion = (string) @file_get_contents($appVersionFile);

        $pubVersion = $pubCode = null;
        if (preg_match('/^\s*version:\s*(\d+\.\d+\.\d+)\+(\d+)\s*$/m', $pubspec, $matches)) {
            $pubVersion = $matches[1];
            $pubCode = (int) $matches[2];
        }

        $appLatest = $appCode = null;
        if (preg_match("/'latest_version'\s*=>\s*'([^']+)'/", $appVersion, $matches)) {
            $appLatest = $matches[1];
        }
        if (preg_match("/'latest_version_code'\s*=>\s*(\d+)/", $appVersion, $matches)) {
            $appCode = (int) $matches[1];
        }

        if ($pubVersion === null || $pubCode === null) {
            return ['pubspec.yaml Android tidak memuat versi x.y.z+build yang valid'];
        }
        if ($appLatest === null || $appCode === null) {
            return ['AppVersion.php tidak memuat latest_version/latest_version_code'];
        }
        if ($pubVersion !== $appLatest || $pubCode !== $appCode) {
            return ["Versi Android tidak sinkron: pubspec.yaml {$pubVersion}+{$pubCode} vs AppVersion.php {$appLatest}+{$appCode}"];
        }

        return [];
    }

    /**
     * @return list<string>
     */
    private function links(string $file): array
    {
        $content = (string) @file_get_contents($file);
        preg_match_all('/\]\(([^)\s]+)\)/', $content, $matches);

        return $matches[1] ?? [];
    }

    private function isExternalOrAnchor(string $link): bool
    {
        return $link === ''
            || str_starts_with($link, '#')
            || preg_match('~^(https?:|mailto:|tel:)~i', $link) === 1
            || str_contains($link, '{');
    }

    private function resolve(string $link, string $baseDir): ?string
    {
        $path = preg_replace('/#.*$/', '', $link);
        $path = str_replace('/', DIRECTORY_SEPARATOR, (string) $path);

        if ($path === '') {
            return null;
        }

        return realpath($baseDir . DIRECTORY_SEPARATOR . $path) ?: null;
    }
}
