# Setup & Operasional

## Prasyarat

- PHP 8.1+ (disarankan sesuai runtime server; dev terdeteksi 8.2.x)
- Ekstensi PHP: `intl`, `mbstring`, `mysqli`/`mysqlnd`, `curl`, `json`, `gd` (untuk image), `openssl`
- Untuk test otomatis: `sqlite3` + `pdo_sqlite` (test DB `:memory:`, tidak menyentuh MySQL)
- Composer
- MySQL/MariaDB
- Web server Apache/Nginx dengan document root ke `public/` (atau `php spark serve` untuk dev)

## Instalasi lokal (XAMPP/Windows)

```powershell
cd C:\xampp\htdocs\sisparGO
composer install
Copy-Item .env.example .env
# edit .env: app.baseURL, database.default.*
php spark migrate
```

Jalankan:
- Apache XAMPP: akses `http://localhost/sisparGO/public/`
- CLI dev server:
  ```powershell
  php spark serve --host localhost --port 8080
  ```

## Konfigurasi `.env`

Lihat template: [`.env.example`](../.env.example).

Minimal yang harus diisi untuk lokal:
- `CI_ENVIRONMENT = development`
- `app.baseURL`
- `database.default.hostname/database/username/password/port`

Konfigurasi opsional (isi bila modul dipakai):
- `TURNSTILE_SITE_KEY` — validasi anti-bot.
- `bankJatim.*` — kredensial Bank Jatim/SNAP/VA.
- `login.maxAttempts`, `login.lockoutMinutes` — throttle login.
- `FCM_PROJECT_ID`, `FCM_SERVICE_ACCOUNT_PATH` — push notification.

**Jangan commit `.env` atau service account JSON.**

## Database

- DB default: lihat `.env` (lokal 2026-12-13: `sispargo`; deployment lain bisa `dishub2026`). Konfigurasi: `.env` / `app/Config/Database.php`.
- Migrations: `app/Database/Migrations/`.
- Jalankan:
  ```bash
  php spark migrate
  php spark migrate:status
  ```
- **Penting:** jika DB berasal dari dump yang skemanya sudah ter-migrasi tetapi tabel `migrations` kosong/parsial, jangan langsung `php spark migrate` (migrasi legacy tidak idempotent). Ikuti prosedur baseline di [DATABASE.md](DATABASE.md#status-migrasi--rekonsiliasi-2026-12-13).

Catatan:
- Project ini punya data existing besar; untuk staging/dev gunakan dump tersanitasi.
- Beberapa tabel legacy belum sepenuhnya tercakup migration (lihat [DATABASE.md](DATABASE.md)).

## Docker (opsional)

`docker-compose.yml` menyediakan `web`, `db` (MySQL 8), `phpmyadmin`.

```bash
docker compose up -d --build
```

Sesuaikan:
- port host (default 8080/3306/8081)
- credential DB di compose vs `.env`
- network `ci4_network` (compose saat ini menandai external)

## Struktur runtime

- Document root: `public/`
- Writable runtime: `writable/cache`, `writable/logs`, `writable/session`, `writable/uploads`
- Upload pendaftaran privat: `writable/uploads/pendaftaran_anggota/` (jangan expose publik)

Pastikan folder `writable/` writable oleh user web server.

## Perintah berguna

```bash
composer install
composer test
php spark migrate
php spark migrate:status
php spark routes
php spark cache:clear
```

## Troubleshooting

- **404/asset tidak ketemu di XAMPP**: pastikan akses lewat `/public/` atau DocumentRoot diarahkan ke `public/`.
- **Redirect login loop**: cek `app.baseURL`, cookie/session path, dan tabel `users`.
- **DB connection error**: cek `database.default.*` di `.env`; pastikan port MySQL sesuai.
- **`composer test` gagal "sqlite3 not loaded"**: aktifkan `extension=sqlite3` di `php.ini`, restart shell. Detail: [TESTING.md](TESTING.md).
- **Upload gagal**: cek permission `writable/uploads` dan limit `upload_max_filesize`/`post_max_size`.
- **Webhook VA tidak tercatat**: cek log `writable/logs/`, payload, idempotency `coreReferenceNo`, dan konfigurasi secret/signature.
- **Push notif gagal**: cek `FCM_SERVICE_ACCOUNT_PATH` readable dan project ID benar.

## Deploy checklist (ringkas)

- Set `CI_ENVIRONMENT=production`.
- Set `app.baseURL` sesuai domain.
- Secret hanya di env/server secret manager.
- Jalankan `composer install --no-dev --optimize-autoloader`.
- Jalankan `php spark migrate` terkontrol.
- Pastikan `public/` sebagai document root; `writable/` tidak publik.
- Aktifkan HTTPS.
- Review [SECURITY.md](SECURITY.md) sebelum go-live refactor.
