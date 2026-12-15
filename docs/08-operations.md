# 08 — Operasi (Deploy dan Maintenance)

## Deploy

1. Siapkan server: PHP 8.1+, ekstensi `intl mbstring mysqli curl json gd`,
   `mod_rewrite`/aturan rewrite, MySQL 8, Composer.
2. `composer install --no-dev --optimize-autoloader` (produksi).
3. Salin [`.env.example`](../.env.example) → `.env`; isi
   `CI_ENVIRONMENT=production`, `app.baseURL` (HTTPS), DB, Turnstile, FCM.
   Integrasi bank dibiarkan `bankJatim.enabled = false` sampai kredensial dan
   kontrak siap (lihat `app/Config/BankJatim.php`).
4. Jalankan migrasi sesuai status DB (lihat [02-getting-started](02-getting-started.md)).
5. Arahkan DocumentRoot ke `public/`; pastikan `writable/` dapat ditulis PHP
   dan tidak dapat diakses web. Batasi permission untuk **user PHP di server
   Anda** (lihat bagian permission `writable/` di bawah; di cPanel user PHP
   adalah user akun hosting, bukan `www-data`).
   `public/uploads/.htaccess` menolak eksekusi skrip untuk Apache; untuk nginx
   pakai contoh [deploy/nginx-uploads.conf](../deploy/nginx-uploads.conf).
6. Smoke test: `GET /login` → login → dashboard → satu ekspor potensi.
7. Catat URL backend final ke aplikasi Android (`baseURL` client) dan ke
   [00-project-map.md](00-project-map.md) bila berubah.

Atau via Docker: sesuaikan `docker-compose.yml` (nama DB, kredensial, network
eksternal `ci4_network`) lalu `docker compose up -d`.

## CI (GitHub Actions)

Workflow [`.github/workflows/ci.yml`](../.github/workflows/ci.yml) berjalan pada
push ke `main` dan setiap pull request:

| Job | Isi |
| --- | --- |
| `lint` | `composer validate --no-check-publish` + `php -l` untuk semua berkas `app/**` dan `public/**` |
| `tests` | `composer install`, lalu `vendor/bin/phpunit` (152 test) |

Pull request memakai
[`.github/pull_request_template.md`](../.github/pull_request_template.md) yang
memuat tingkat risiko, bukti verifikasi, dan daftar dokumen yang diperbarui
(lihat [11-ai-workflow.md](11-ai-workflow.md)).

## Logging

- Webhook VA: tiap request dicatat (`[VA-NOTIFY]`) dengan header penting, IP,
  `signature_present`, ukuran body, dan `body_sha256`. Body transaksi dan
  `X-SIGNATURE` **tidak** dicatat mentah.
- Penolakan role: `[ROLE-FILTER] denied role=... uri=...` (level warning).
- Log umum CI4 mengikuti `app/Config/Logger.php`.

### Retensi dan permission log

Pembersihan log lama dapat dijalankan manual (penjadwalan cron belum
dikonfigurasi):

```bash
php spark logs:prune --days=14 --dry-run   # lihat kandidat
php spark logs:prune --days=14             # hapus
```

Batasi `writable/` sehingga hanya user proses PHP yang dapat menulis, dan
berkas log tidak dapat dibaca user lain. Cari dulu user proses PHP di server
(`www-data` hanya contoh Debian/Ubuntu; Rocky/Alma/CentOS bisa `apache` atau
`nginx`, hosting/cPanel bisa user akun):

```bash
ps -eo user,comm,args | grep -E 'php-fpm|php-cgi|httpd|apache|nginx' | grep -v grep
ls -ld writable writable/logs
```

Di cPanel dengan PHP-FPM, user PHP adalah **user akun hosting** (bukan
`www-data`/`nobody`). Di server cPanel + Apache, `public/uploads/.htaccess`
berlaku; `deploy/nginx-uploads.conf` hanya untuk server nginx.

Ganti `<user>` dengan user yang ditemukan:

```bash
chown -R <user>:<user> writable
find writable -type d -exec chmod 750 {} \;
find writable -type f -exec chmod 640 {} \;
```

`writable/` berada di luar `public/` dan tidak boleh masuk backup publik.

## Backup

- Database harian (mysqldump) + retensi; uji restore berkala.
- `public/uploads/` dan `writable/uploads` dibackup terpisah dari kode.
- Kode + `docs/` berversion di Git; JANGAN masukkan `.env`, `writable/*`
  runtime, `uploads/*`, `sisparGO.zip`, `build/` ke repo bersih.

## Git hook (opsional, disarankan)

Aktifkan sekali per clone:

```bash
git config core.hooksPath .githooks
```

`.githooks/pre-commit` menjalankan `php -l` untuk berkas PHP yang di-stage dan
`php spark docs:check` bila ada perubahan `docs/`, `AGENTS.md`, atau `README.md`.

## Rilis aplikasi Android & manifest versi

Detail integrasi ada di [13-mobile-app.md](13-mobile-app.md). Ringkasnya:

1. Naikkan versi di `pubspec.yaml` repo Android (`version: x.y.z+build`) atau
   lewat `tool/build.ps1`.
2. Update `app/Controllers/AppVersion.php`:
   `latest_version`, `latest_version_code`, `minimum_version_code`,
   `store_url`, dan `message`.
3. Jalankan verifikasi backend (`composer test`, `php spark docs:check`) dan
   Android (`flutter analyze`, `flutter test`).
4. Build APK/AAB, unggah ke Play Store, deploy backend, lalu verifikasi
   `GET https://sispargo.sinarumi.co.id/api/app/version`.
5. Uji dialog pembaruan dari build lama dan pastikan `store_url` mengarah ke
   package `com.dishubkotabogor.sispargo`.

## Rotasi password legacy

Dipakai bila database masih memiliki akun dengan password legacy
`jukirmalang` (lihat [07-security.md](07-security.md)):

1. Backup tabel terlebih dahulu, misalnya:
   ```sql
   CREATE TABLE dishub_anggota_backup_YYYYMMDD AS
   SELECT anggota_id, password, must_change_password FROM dishub_anggota;
   ```
2. Buat hash bcrypt password sementara (jangan simpan password sementara di
   dokumentasi/commit):
   ```bash
   php -r "echo password_hash('GANTI_PASSWORD_SEMENTARA', PASSWORD_DEFAULT), PHP_EOL;"
   ```
3. Update akun terdampak dengan hash tersebut dan set
   `must_change_password = 1` (gunakan transaksi; sesuaikan `WHERE` dengan
   daftar akun hasil verifikasi):
   ```sql
   START TRANSACTION;
   UPDATE dishub_anggota
   SET password = '<HASH_BCRYPT_BARU>',
       must_change_password = 1
   WHERE anggota_id IN (<DAFTAR_ID_TERDAMPAK>);
   COMMIT;
   ```
   Untuk mengganti seluruh akun, hilangkan klausa `WHERE`.
4. Verifikasi jumlah akun `must_change_password = 1`, lalu minta pengguna login
   dan mengganti password saat diminta aplikasi.
5. Catat hasil rotasi di laporan operasi; jangan mencatat password sementara.

## Maintenance di aplikasi

- `maintenance/git-pull`: pull source dari repo Git yang dikonfigurasi
  (dalam `authGuard`; perlakukan sebagai operasi sensitif). Ada opsi
  **jalankan `php spark migrate` setelah pull** (checkbox, default aktif);
  migrasi data tidak dijalankan ulang — baseline manual bila database berasal
  dari dump.
- Endpoint `admin/maintenance/hash-legacy-passwords` sudah dihapus (password
  legacy hardcoded tidak dipakai lagi); akun baru memakai password acak.
- `ai:brief`: konteks ringkas untuk sesi AI (route, test, feature flag,
  migrasi tertunda).
- `docs:check`: periksa berkas wajib `docs/`, keterdaftaran di `00-indeks.md`,
  tautan relatif, dan sinkronisasi versi `pubspec.yaml` Android dengan
  `AppVersion.php` bila repo Android tetangga tersedia. Dijalankan juga di CI.
- `migrate:baseline`: catat migrasi yang sudah tercakup dump (tanpa eksekusi).
  `--dry-run` untuk pratinjau, `--exclude=` untuk melewati versi tertentu.
- `security:api-tokens`: periksa tabel `api_tokens` (format token, duplikat,
  token tanpa anggota, token > 90 hari) tanpa menampilkan token utuh. Opsi
  `--prune` menghapus token tidak valid/tanpa anggota; pengguna harus login
  ulang.
- `import/*`: **dinonaktifkan** (`feature.import = false`); semua route
  mengembalikan 404. Route yang mengambil foto dari server lama
  (`import/photos`, `import/sync-anggota-foto`) sudah dihapus. Import JSON
  (`import/anggota-foto-json`) tetap ada tetapi nonaktif.
