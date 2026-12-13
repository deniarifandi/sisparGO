# Testing

Panduan singkat test otomatis dan manual untuk refactor sisparGO.

## Perintah

```bash
composer test
# atau
vendor/bin/phpunit
```

Baseline 2026-12-13: **61 test, 114 assertion, OK** (PHP 8.2 + PHPUnit 11.5).

Jika ingin coverage (butuh Xdebug/PCOV):

```bash
XDEBUG_MODE=coverage vendor/bin/phpunit --coverage-text
```

> Blok `<coverage>` di `phpunit.xml.dist` sengaja dihapus agar `composer test` tidak gagal dengan warning "No code coverage driver available". Coverage dijalankan manual saat driver tersedia.

## Struktur

```
tests/
  unit/       Test unit murni (tanpa HTTP/DB)
  feature/    Test HTTP end-to-end lewat router/filter (tanpa data fixture)
  manual/     Skrip manual environment-specific (tidak dijalankan PHPUnit)
```

Semua test otomatis berjalan di `ENVIRONMENT=testing`. `app/Config/Database.php` otomatis memakai grup `tests` (SQLite3 `:memory:`), sehingga **tidak menyentuh DB `sispargo`/`dishub2026`**.

## Cakupan saat ini

| File | Mengunci perilaku |
|---|---|
| `tests/unit/SisparmaNotifyValidationTest.php` | Validasi payload webhook VA: field wajib, VA 8-32 digit, referensi maks 250, tanggal valid, amount >= 0, currency 3 huruf, normalisasi amount/tanggal |
| `tests/unit/RoleFilterTest.php` | `RoleFilter`: parsing argumen role, allow role 0-3, deny role 4, unauthenticated 401, GET redirect vs XHR JSON |
| `tests/feature/WebhookNotifyTest.php` | `POST /api/v1.0/transfer-va/va-notify`: payload invalid -> HTTP 400 `4000002` (tanpa DB write) |
| `tests/feature/KendalaAccessTest.php` | Filter route kendala terdaftar (`authGuard` + `role:0,1,2,3`), guest ditolak, role 4 ditolak untuk approve/reject/updatePotongan |
| `tests/feature/PotensiRealisasiApiTest.php` | Guard parameter `tahun` pada API potensi-realisasi (bulanan & tahunan) -> 400 |

## Yang sengaja belum dicakup

Test otomatis saat ini fokus pada **guard/validasi yang tidak butuh fixture**. Belum ada characterization test yang menulis/membaca tabel bisnis karena belum ada fixture DB uji tersanitasi. Prioritas berikutnya:

1. Webhook happy-path + duplikat `coreReferenceNo` (butuh tabel `transaksi`/`dump_transaksi` di DB uji).
2. Potensi/realisasi happy-path per bulan/tahun (fixture `potensi`, `transaksi`, `kendala`).
3. Pendaftaran anggota: store idempotent, revisi, approval + linking akun.
4. Alur kendala role 0-3 (approve/reject/update potongan) dengan fixture.

Untuk skenario DB-heavy sementara gunakan `tests/manual/` (lihat peringatan di bawah) atau smoke checklist [BASELINE_SMOKE_TEST.md](BASELINE_SMOKE_TEST.md).

## Test manual

`tests/manual/*.php` adalah skrip environment-specific yang **membaca/menulis DB lokal** dan/atau memanggil controller langsung:

- `realisasi_performance.php` — benchmark/regression read-only, butuh file controller baseline sebagai argumen.
- `registration_approval.php` / `registration_revision.php` — membuat data uji lalu memverifikasi alur pendaftaran.

Jalankan hanya di DB development/backup, bukan production. Script ini tidak dijalankan oleh `composer test`.

## Menambah test baru

- Unit test: extend `CodeIgniter\Test\CIUnitTestCase`, letakkan di `tests/unit/`.
- Feature test: gunakan `FeatureTestTrait`, letakkan di `tests/feature/`; panggil path relatif terhadap `baseURL` test (mis. `kendala/approve`).
- Data provider pakai atribut `#[DataProvider('method')]` (bukan doc-comment) agar tidak kena deprecation PHPUnit 11.
- Jangan bergantung pada data DB live; jika butuh DB, siapkan fixture/seed khusus grup `tests`.
