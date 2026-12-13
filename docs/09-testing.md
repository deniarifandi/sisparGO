# 09 — Pengujian (Testing)

## Strategi

- **Unit**: filter dan validasi murni (`tests/unit/`).
- **Feature**: permukaan route + DB (`tests/feature/`).
- **Manual**: skenario DB-heavy environment-spesifik (`tests/manual/`,
  TIDAK otomatis).

Konfigurasi: `phpunit.xml.dist` — suite `App` atas `./tests`, bootstrap
`system/Test/bootstrap.php`, `failOnRisky` + `failOnWarning` aktif, log ke
`build/logs/`.

## Suite (10 berkas)

| Berkas | Target |
| --- | --- |
| `tests/unit/RoleFilterTest.php` | Izin/tolak matriks role |
| `tests/unit/SisparmaNotifyValidationTest.php` | Validasi payload webhook |
| `tests/feature/AdminSurfaceAccessTest.php` | Akses permukaan admin |
| `tests/feature/KendalaAccessTest.php` | Akses endpoint kendala |
| `tests/feature/KendalaManagementDbTest.php` | Manajemen kendala + DB |
| `tests/feature/PendaftaranDbTest.php` | Pendaftaran + DB |
| `tests/feature/PotensiRealisasiApiTest.php` | Rekap potensi API |
| `tests/feature/PotensiRealisasiDbTest.php` | Potensi + DB |
| `tests/feature/WebhookNotifyDbTest.php` | Webhook + DB |
| `tests/feature/WebhookNotifyTest.php` | Webhook tanpa DB |

Baseline yang dilaporkan README (2026-12-13): 61 test / 114 assertion,
semua lulus. Verifikasi ulang dengan perintah di bawah sebelum rilis.

## Cara menjalankan

```bash
composer test
# atau
vendor/bin/phpunit
```

## Gap yang diketahui

- Endpoint mobile `/api/*` tanpa `authToken` belum teruji dari sisi otorisasi.
- Alur `register` publik dan impor CSV minim test karakterisasi.
- Bila kontrak `/api/*` berubah untuk aplikasi Android, tambah/ubah test
  `PotensiRealisasiApiTest` (atau sejenisnya) sebagai pengunci kontrak agar
  kedua sisi tidak diam-diam tidak sinkron.
- Rencana: tambah test karakterisasi tiap kali logika dipindah ke service
  layer (lihat [10-suggestions](10-suggestions.md)).
