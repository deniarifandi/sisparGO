# 09 — Pengujian (Testing)

## Status saat ini (2026-12-14)

- Folder `tests/` **ada dan ter-version** (`.gitignore` tidak lagi mengabaikan
  `/tests`). Suite dipulihkan dari cabang `refactor/baseline-docs`.
- `composer test` (alias `phpunit`) **lulus**: **150 test, 462 assertion**
  (PHPUnit 11.5, PHP 8.2).
- Sebagian test memakai fixture SQLite (`tests/_support/Database/`), jadi tidak
  memerlukan database MySQL untuk berjalan.
- CI (`.github/workflows/ci.yml`) menjalankan `composer validate` + `php -l`,
  lalu `vendor/bin/phpunit` karena folder `tests/` sudah tersedia.
- Konfigurasi [phpunit.xml.dist](../phpunit.xml.dist): suite `App` atas
  `./tests`, bootstrap `system/Test/bootstrap.php`, `failOnRisky` +
  `failOnWarning` aktif, cache di `build/.phpunit.cache`.

## Isi suite

| Berkas | Cakupan |
| --- | --- |
| `tests/unit/RoleFilterTest.php` | normalisasi argumen `role:`, 401/403/302 |
| `tests/unit/ApiTokenAuditTest.php` | pola token, deteksi token ganda/orphan, prune |
| `tests/unit/MigrationBaselineTest.php` | parse nama migrasi, pending, baseline idempotent |
| `tests/unit/SparkRunnerTest.php` | perintah `spark` dan deteksi binary PHP |
| `tests/unit/DocsCheckTest.php` | berkas wajib docs, indeks, deteksi tautan rusak |
| `tests/unit/ProjectBriefTest.php` | deteksi route, jumlah test, dan feature flag |
| `tests/unit/SisparmaNotifyValidationTest.php` | validasi payload webhook VA |
| `tests/unit/UploadServiceTest.php` | nama unggahan dari MIME, bukan ekstensi klien |
| `tests/unit/PruneLogsTest.php` | retensi log harian (`logs:prune`) |
| `tests/feature/AdminSurfaceAccessTest.php` | filter route, legal-documents, impor foto, chat, kelola user, hash legacy |
| `tests/feature/KendalaAccessTest.php` | kendala backoffice wajib login + role 0–3 |
| `tests/feature/KendalaApiAccessTest.php` | kendala mobile: `authToken`, penolakan token legacy, kepemilikan ID/VA |
| `tests/feature/MobileApiAccessTest.php` | endpoint `/api/*` per-ID: `authToken` + kepemilikan data |
| `tests/feature/ApiContractTest.php` | kontrak bentuk respons `/api/*` untuk Android (`status` boolean, ADR-008 di [99-decisions.md](99-decisions.md)) |
| `tests/feature/KtaUploadContractTest.php` | amplop error `POST /api/upload/{jenis}` (`status:false`, `message`, `errors`) |
| `tests/feature/ImportDisabledTest.php` | fitur import nonaktif: route 404 |
| `tests/feature/WebhookNotifyTest.php` | webhook VA: struktur, format, signature |
| `tests/feature/PotensiRealisasiApiTest.php` | kontrak `/api/transaksi/va/.../potensi-realisasi` |
| `tests/feature/*DbTest.php` | karakterisasi DB (SQLite fixture): kendala, pendaftaran, potensi, webhook |
| `tests/manual/*.php` | skrip manual (tidak otomatis): realisasi, persetujuan/revisi pendaftaran |

## Strategi

- **Unit**: filter/validasi murni (`tests/unit/`), mis. `RoleFilter`,
  `AuthGuard`, `AuthToken`, validasi webhook.
- **Feature**: permukaan route + DB (`tests/feature/`).
- **Manual**: skenario DB-heavy environment-spesifik (`tests/manual/`,
  TIDAK otomatis).

## Cara menjalankan

```bash
composer test
# atau
vendor/bin/phpunit
```

Verifikasi tambahan yang sama dengan CI:

```bash
composer validate --no-check-publish
php -l <berkas yang diubah>
```

## Gap yang diketahui

- Endpoint `/api/*` per-ID sudah memakai `authToken`. `ApiContractTest` baru
  mengunci bentuk respons 12 endpoint (lihat tabel di atas); endpoint lain
  (mis. `SisparmaApp` lainnya, `KtaUploadController`, `va-notify`) belum
  terkunci.
- Alur `register` publik minim test karakterisasi; fitur import dinonaktifkan
  (`feature.import=false`) sehingga tidak menjadi prioritas test.
- Matriks role terkunci lewat `AdminSurfaceAccessTest` untuk user, potensi,
  admin pendaftaran, dan maintenance. Route baca lain belum diuji per role.
- Bila kontrak `/api/*` berubah untuk aplikasi Android, tambah/ubah test
  pengunci kontrak agar kedua sisi tidak diam-diam tidak sinkron.
- Rencana: tambah test karakterisasi tiap kali logika dipindah ke service
  layer (lihat [10-suggestions.md](10-suggestions.md)).
