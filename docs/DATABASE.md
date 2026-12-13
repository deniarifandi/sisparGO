# Database

Ringkasan skema database untuk kebutuhan operasional/refactor. Sumber detail legacy: [05_DATABASE_CURRENT.md](05_DATABASE_CURRENT.md), [06_DATABASE_PROBLEMS.md](06_DATABASE_PROBLEMS.md), [07_DATABASE_PROPOSED.md](07_DATABASE_PROPOSED.md), [08_DATABASE_MAPPING.md](08_DATABASE_MAPPING.md), [09_ERD.md](09_ERD.md).

## Koneksi

- Driver: MySQLi
- DB default: **lihat `.env`** (`database.default.*`). Lingkungan lokal saat ini (2026-12-13): `sispargo`. Deployment/legacy lain bisa memakai `dishub2026`; jangan hardcode nama DB di kode.
- Konfigurasi: `.env` (`database.default.*`) dan `app/Config/Database.php`

## Tabel domain utama (as-is)

| Domain | Tabel | Fungsi |
|---|---|---|
| User/admin | `users` | Akun backoffice, role |
| Auth support | `auth_remember_tokens`, `auth_login_attempts` | remember-me, throttle login (berdasarkan kode/migrasi) |
| Master jukir | `dishub_anggota` | Data jukir/koordinator |
| Master titik parkir | `dishub_titpar` | Lokasi/titik parkir |
| Penugasan | `dishub_titpargrup` | Relasi jukir-titik + shift/role penugasan |
| VA | `va_owner` | Nomor VA, pemilik, metadata |
| Potensi | `potensi` | Target harian/mingguan/bulanan/tahunan |
| Transaksi | `transaksi` | Setoran VA sukses/tercatat |
| Duplikat/log VA | `dump_transaksi`, `dump_inquiry` | Duplikat callback / raw inquiry |
| Kendala | `kendala` | Dispensasi/pengajuan kendala + approval |
| Karcis | `tiket` | Distribusi karcis fisik |
| Wilayah | `kelurahan` | Kecamatan/kelurahan |
| Jenis retribusi | `retritype` | TJU/TKP/dll |
| Pendaftaran legacy | `register`, `register_anggota`, `register_titpar` | Alur pendaftaran lama/KTA |
| Pendaftaran baru | `pengajuan_pendaftaran_anggota` (+ riwayat terkait migrasi) | Pengajuan pendaftaran anggota via API/admin |
| Komunikasi | `chat_rooms`, `chat_messages`, `whatsapp` | Chat internal/log WA |
| API/device | `api_tokens`, tabel device push token | Auth/token device |
| Legal | `legal_documents` | Dokumen kebijakan/syarat |
| Lain | `kta_perpanjangan` | Perpanjangan KTA (ada file SQL/migrasi terkait) |

> Jumlah baris/volume historis ada di [05_DATABASE_CURRENT.md](05_DATABASE_CURRENT.md) (snapshot audit; bisa berubah).

## Migrations

Migrations ada di `app/Database/Migrations/` (2026-09 s.d. 2026-10). Cakup antara lain:
- auth remember token
- potensi riwayat
- field kendaraan/surat penunjukan pada titik parkir
- pengajuan pendaftaran anggota + review/audit/history/link account
- hash legacy default password
- legal documents + adaptasi
- device push tokens
- retritype dikelola dishub
- role admin utama

Jalankan:
```bash
php spark migrate
php spark migrate:status
```

### Status migrasi & rekonsiliasi (2026-12-13)

**Konteks:** `.env` lokal menunjuk DB `sispargo`. `migrations` di DB itu hanya mencatat 2 migrasi (batch 1), sehingga `php spark migrate:status` menampilkan **12 migrasi pending** (`2026-10-14-000003` s.d. `2026-10-27-000001`).

**Hasil verifikasi read-only:** seluruh efek 12 migrasi tersebut **sudah ada** di DB `sispargo`:
- kolom `dishub_titpar.titpar_jenis_kendaraan`, `dishub_titpar.titpar_surat_penunjukan`
- tabel `pengajuan_pendaftaran_anggota` (+ kolom `diproses_oleh`, `diproses_at`, `anggota_id`)
- tabel `pengajuan_pendaftaran_riwayat`
- kolom/index `dishub_anggota.pendaftaran_id` (+ unique `uq_anggota_pendaftaran`), `must_change_password`, index `idx_anggota_nik`
- tabel `legal_documents` (2 row, judul sudah “SISPARGO Kota Bogor”)
- tabel `device_push_tokens`
- row `retritype` = `Dikelola Dishub`
- tidak ada password default plaintext `jukirmalang`

**JANGAN langsung `php spark migrate` di DB ini.** Migrasi legacy tidak idempotent untuk kondisi “skema sudah ada”:
- `addColumn`/`createTable` existing akan error (000003-000008).
- `CreateLegalDocuments` memakai `createTable(..., true)` lalu **insert seed tanpa cek**, berisiko duplikasi dokumen.
- `AddAdminUtamaRole` menggeser role `2->3` dan `3->4` setiap kali dijalankan (tidak idempotent), sehingga role user bisa berubah salah.
- `HashLegacyDefaultPasswords` saat ini no-op (tidak ada plaintext default), tetapi tetap harus dianggap mutasi data.

**Tindakan yang sudah dieksekusi (2026-12-13):**
1. Backup DB lebih dulu: `mysqldump` DB `sispargo` -> `work/baseline/sispargo_backup_20261213_073504.sql` (~7,5 MB, lokal dan tidak di-commit; folder `work/` di-ignore).
2. Baseline riwayat migrasi: 12 migrasi ditandai applied **tanpa menjalankan DDL**. Karena kolom `version` di tabel `migrations` tidak unique, insert dilakukan dengan cek `SELECT ... WHERE version = ?` lebih dulu (bukan `INSERT IGNORE` buta).
3. Batch mengikuti sejarah DB `dishub2026`: `000003`-`000004` batch 2, sisanya batch 3.
4. Verifikasi hasil:
   - `migrations` = 14 row, tidak ada pending di `php spark migrate:status`.
   - `php spark migrate` menjadi no-op (tidak menambah batch baru).
   - `legal_documents` tetap 2 row (tidak ada duplikasi seed).
   - Role user tidak berubah (`superadmin`=0, `admin1bogor`=2).
   - Aplikasi tetap jalan: `GET /login` 200, `GET /kendalaindex` 302 (authGuard).

Contoh SQL baseline untuk environment lain (jalankan **setelah backup**; ulangi per versi atau gunakan script dengan cek `version`):
```sql
INSERT INTO `migrations` (`version`,`class`,`group`,`namespace`,`time`,`batch`)
SELECT '2026-10-14-000003','App\\Database\\Migrations\\AddJenisKendaraanToDishubTitpar','default','App',UNIX_TIMESTAMP(),2
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `version`='2026-10-14-000003');
-- ulangi pola yang sama untuk 11 versi lainnya (lihat daftar di atas)
```

> Catatan: `INSERT IGNORE` tidak cukup sebagai pengaman di skema ini karena `version` tidak diberi unique key.

**Catatan lintas environment:**
- DB `dishub2026` sudah mencatat 12 migrasi ini (batch 2/3), tetapi juga punya versi migrasi yang **tidak ada di repo** (`2026-11-01-000001`, `2026-11-25-000001`, `2026-12-12-*`) dan tabel `app_versions`, `official_letters`, `official_letter_recipients` yang tidak ada di `sispargo`. Jangan salin migrasi antar-environment tanpa menyelaraskan source code.
- `AdaptLegalDocumentsToSispargo` tidak tercatat di `dishub2026`; di `sispargo` judul dokumen sudah teradaptasi. Migrasi ini idempotent (replace string), jadi aman ditandai applied.

**Untuk instalasi baru/kosong:** jalankan migrasi normal dari awal; jangan pakai baseline SQL di atas.

## Catatan penting / inkonsistensi diketahui

1. **`koor_id` pada `dishub_anggota`**: audit `05_DATABASE_CURRENT.md` mencatat ketidakkonsistenan (catatan koreksi menyebut kolom tidak ada, tabel di dokumen lama sempat mencantumkan). Sebelum refactor skema/query, verifikasi ke DB aktual.
2. **Relasi VA/anggota/titpar**: sebagian relasi historis memakai string/konvensi longgar; jangan asumsikan FK aktif semua.
3. **Duplikasi model pendaftaran**: ada tabel `register*` legacy dan `pengajuan_pendaftaran_anggota` yang lebih baru.
4. **Status/role sebagai magic number/string**: perlu normalisasi bertahap dengan mapping kompatibel.
5. **Idempotency webhook**: transaksi mengandalkan pengecekan `coreReferenceNo` (pastikan indeks/constraint saat refactor).
6. **Query khusus MySQL**: `FOR UPDATE` dan `YEAR()` tidak didukung SQLite. Gunakan `App\Libraries\DbLock::forUpdate($db)` untuk row lock dan predikat rentang tanggal untuk filter tahun agar kode tetap bisa diuji lewat fixture SQLite (`docs/TESTING.md`).

## Aturan perubahan schema (refactor)

- Semua perubahan schema lewat migration CI4.
- Jangan rename/drop kolom yang masih dipakai tanpa fase kompatibilitas.
- Untuk data besar (`transaksi`, `dishub_anggota`, `dishub_titpargrup`): uji migration di copy data produksi tersanitasi.
- Tambahkan indeks berdasarkan query nyata (VA, tanggal transaksi, coreReferenceNo, NIK, status).
- Dokumentasikan dampak backward compatibility (API/mobile/webhook/laporan).
- Fixture test (`tests/_support/Database/schema.sqlite.sql`) hanya mencerminkan kolom yang dipakai. Saat menambah query/kolom baru pada jalur yang diuji, perbarui fixture dan seed agar test DB tetap relevan.

## Verifikasi cepat

```sql
SHOW TABLES;
DESCRIBE users;
DESCRIBE dishub_anggota;
DESCRIBE dishub_titpar;
DESCRIBE transaksi;
```

Untuk audit mendalam gunakan dokumen `05`-`09`.
