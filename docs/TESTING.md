# Testing

Panduan singkat test otomatis dan manual untuk refactor sisparGO.

## Perintah

```bash
composer test
# atau
vendor/bin/phpunit
```

Baseline 2026-12-13: **78 test, 236 assertion, OK** (PHP 8.2 + PHPUnit 11.5).

Jika ingin coverage (butuh Xdebug/PCOV):

```bash
XDEBUG_MODE=coverage vendor/bin/phpunit --coverage-text
```

> Blok `<coverage>` di `phpunit.xml.dist` sengaja dihapus agar `composer test` tidak gagal dengan warning "No code coverage driver available". Coverage dijalankan manual saat driver tersedia.

## Struktur

```
tests/
  _support/Database/schema.sqlite.sql   Skema SQLite tersanitasi (hanya kolom yang dipakai)
  _support/Database/FixtureDatabase.php Reset + seed data uji sebelum tiap test DB
  _support/DatabaseTestCase.php         Base class test DB (setUp fixture + mode transisi webhook)
  unit/       Test unit murni (tanpa HTTP/DB)
  feature/    Test HTTP end-to-end lewat router/filter
  manual/     Skrip manual environment-specific (tidak dijalankan PHPUnit)
```

Semua test otomatis berjalan di `ENVIRONMENT=testing`. `app/Config/Database.php` otomatis memakai grup `tests` (SQLite3 `:memory:`), sehingga **tidak menyentuh DB `sispargo`/`dishub2026`**.

## Prasyarat ekstensi

Test DB memerlukan ekstensi PHP `sqlite3` dan `pdo_sqlite`:

```bash
php -m | findstr sqlite
```

Di XAMPP Windows, aktifkan `extension=sqlite3` pada `C:\xampp\php\php.ini` (baris `;extension=sqlite3` di-uncomment) lalu restart shell/web server.

## Fixture database

- `FixtureDatabase::reset()` mengeksekusi `schema.sqlite.sql` (placeholder `{prefix}` diganti prefix koneksi; default test `db_`), lalu mengisi seed deterministik.
- Seed mencakup: `users` (role 0/1/2/4), `kelurahan`, `retritype`, `dishub_anggota`, `dishub_titpar`, `dishub_titpargrup`, `va_owner`, `potensi`, `potensi_riwayat`, `transaksi` (2024 & 2025), dan `kendala` (approved/pending/deleted/lintas tahun).
- VA fixture: `1234567890123456`; potensi bulanan `2.800.000`; anggota `100`.
- Database `:memory:` dibuat ulang per test, jadi test tidak saling mempengaruhi dan tidak butuh MySQL.
- Skema sengaja tanpa foreign key dan hanya memuat kolom yang dipakai jalur kode yang diuji. Tambahkan kolom/tabel saat menambah cakupan.

### Catatan portabilitas

Agar jalur produksi (MySQL) bisa diuji di SQLite:

- `App\Libraries\DbLock::forUpdate($db)` mengembalikan `FOR UPDATE` hanya untuk driver MySQL/Postgre; SQLite mendapat string kosong.
- Query rekap tahunan memakai rentang tanggal (`>=`, `<=`) alih-alih `YEAR(...)`.
- Perilaku produksi tidak berubah; hanya clause khusus MySQL yang dibuat kondisional.

## Cakupan saat ini

| File | Mengunci perilaku |
|---|---|
| `tests/unit/SisparmaNotifyValidationTest.php` | Validasi payload webhook VA: field wajib, VA 8-32 digit, referensi maks 250, tanggal valid, amount >= 0, currency 3 huruf, normalisasi amount/tanggal |
| `tests/unit/RoleFilterTest.php` | `RoleFilter`: parsing argumen role, allow role 0-3, deny role 4, unauthenticated 401, GET redirect vs XHR JSON |
| `tests/feature/WebhookNotifyTest.php` | `POST /api/v1.0/transfer-va/va-notify`: payload invalid -> HTTP 400 `4000002` (tanpa DB write) |
| `tests/feature/WebhookNotifyDbTest.php` | Webhook happy-path tersimpan di `transaksi`; duplikat `coreReferenceNo` + tanggal sama masuk `dump_transaksi`; referensi sama beda tanggal tersimpan lagi |
| `tests/feature/KendalaAccessTest.php` | Filter route kendala terdaftar (`authGuard` + `role:0,1,2,3`), guest ditolak, role 4 ditolak untuk approve/reject/updatePotongan |
| `tests/feature/KendalaManagementDbTest.php` | Role 1/2/3 benar-benar menyimpan approve/reject/update kategori; role 4 tidak mengubah data |
| `tests/feature/PotensiRealisasiApiTest.php` | Guard parameter `tahun` pada API potensi-realisasi (bulanan & tahunan) -> 400 |
| `tests/feature/PotensiRealisasiDbTest.php` | Agregasi bulanan/tahunan: potensi snapshot, pengurangan kendala approved, realisasi per bulan, kendala lintas tahun/deleted diabaikan, VA tidak dikenal -> 404 |
| `tests/feature/PendaftaranDbTest.php` | Store pengajuan + riwayat, idempotensi `request_id`, tolak NIK ganda, revisi mengubah data + riwayat, approval membuat `dishub_anggota` + kredensial + tidak bisa diulang, cek NIK |

## Yang sengaja belum dicakup

1. Signature webhook Bank Jatim (masih mode transisi; `bankJatim.webhookSecret` kosong). Perlu secret/contoh payload asli.
2. Endpoint jukir/aplikasi (`kendala/getvalist`, `kendala/upload`, `kendala/getdata`, `kendala/history`) — belum ada token/auth, konsumen mobile belum diketahui.
3. Upload file nyata (foto kendala, dokumen pendaftaran) — butuh `vfsStream`/temp dir dan validasi tipe file.
4. Alur login nyata, remember-me, dan throttle login.
5. Endpoint publik `anggota/public`, `titpar/public` — perlu keputusan apakah memang publik.

Untuk skenario environment-specific gunakan `tests/manual/` (lihat peringatan di bawah) atau smoke checklist [BASELINE_SMOKE_TEST.md](BASELINE_SMOKE_TEST.md).

## Test manual

`tests/manual/*.php` adalah skrip environment-specific yang **membaca/menulis DB lokal** dan/atau memanggil controller langsung:

- `realisasi_performance.php` — benchmark/regression read-only, butuh file controller baseline sebagai argumen.
- `registration_approval.php` / `registration_revision.php` — membuat data uji lalu memverifikasi alur pendaftaran.

Jalankan hanya di DB development/backup, bukan production. Script ini tidak dijalankan oleh `composer test`.

## Menambah test baru

- Unit test: extend `CodeIgniter\Test\CIUnitTestCase`, letakkan di `tests/unit/`.
- Feature test tanpa DB: gunakan `FeatureTestTrait`, letakkan di `tests/feature/`; panggil path relatif terhadap `baseURL` test (mis. `kendala/approve`).
- Feature test dengan DB: extend `Tests\Support\DatabaseTestCase` dan tambah data di `tests/_support/Database/FixtureDatabase.php` (atau seed khusus test).
- Data provider pakai atribut `#[DataProvider('method')]` (bukan doc-comment) agar tidak kena deprecation PHPUnit 11.
- Jangan bergantung pada data DB live. Jika butuh tabel/kolom baru, tambahkan ke `schema.sqlite.sql` dengan tipe kompatibel SQLite.
