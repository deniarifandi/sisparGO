# 02 — Mulai Cepat (Getting Started)

> Catatan lokasi: panduan ini untuk folder backend web (`sisparGO/`).
> Aplikasi Android dikerjakan di folder terpisah — lihat
> [00-project-map.md](00-project-map.md).

## Prasyarat

- PHP 8.1+ dengan ekstensi `intl`, `mbstring`, `mysqli`/`mysqlnd`, `curl`, `json`.
- MySQL/MariaDB, Composer.
- Opsional: Docker + Docker Compose (untuk `docker-compose.yml`).

## Instalasi

```bash
composer install
cp env .env            # template bawaan repo bernama `env` (belum ada .env.example)
php spark migrate      # HANYA untuk database kosong; lihat catatan di bawah
php spark serve        # atau arahkan DocumentRoot Apache/XAMPP ke public/
```

Akses:

- Web: `http://localhost/sisparGO/public/` (XAMPP) atau URL dari `php spark serve`.
- Login backoffice: `GET /login`.

## Konfigurasi `.env`

Salin dari template [env](../env) — jangan commit `.env` berisi secret.
Repo ini **belum** menyertakan `.env.example` maupun `.env.server`; satu-satunya
template yang ada adalah `env` (kerangka CI4). Sebagian besar key di `env`
masih di-comment, jadi key bank, FCM, dan login di tabel bawah harus
ditambahkan sendiri ke `.env`. Kelompok penting:

| Kelompok | Key | Keterangan |
| --- | --- | --- |
| App | `CI_ENVIRONMENT`, `app.baseURL` | Default XAMPP: `http://localhost/sisparGO/public/` |
| DB | `database.default.*` | hostname, database, username, password, `MySQLi`, port |
| CAPTCHA | `TURNSTILE_SITE_KEY` | Jika form publik memakai Turnstile |
| Throttle | `login.maxAttempts=5`, `login.lockoutMinutes=15` | Batas percobaan login |
| Bank | `bankJatim.partnerId`, `bankJatim.webhookSecret`, `bankJatim.clientId_15088/clientSecret_15088`, `bankJatim.clientId_10325/clientSecret_10325` | Kredensial VA/SNAP |
| Push | `FCM_PROJECT_ID`, `FCM_SERVICE_ACCOUNT_PATH` | File service-account harus di luar web root |

`app.baseURL` inilah yang harus dipakai aplikasi Android sebagai alamat backend
saat development.

## Database

- Nama DB mengikuti `.env` (nama DB lokal diatur di `.env` masing-masing; `docker-compose.yml` memakai `dishub2026`).
- Database kosong → jalankan `php spark migrate`. Daftar migrasi ada di
  [04-domain-and-data.md](04-domain-and-data.md).
- Database dari dump yang skemanya sudah ada → JANGAN `migrate` langsung;
  ikuti prosedur baseline (catat versi migrasi yang sudah tercakup dump),
  lalu lanjutkan migrasi berikutnya.
- Jangan pakai data produksi di lokal tanpa sanitasi.

## Docker (opsional)

`docker-compose.yml` menyediakan tiga service:

| Service | Image | Port | Keterangan |
| --- | --- | --- | --- |
| `web` | build `Dockerfile` (`php:8.3-apache`) | `8080:80` | Ekstensi `mysqli`, `intl`, `gd`; `mod_rewrite` aktif |
| `db` | `mysql:8` | `3306:3306` | DB `dishub2026`, tuning via `mysql.cnf` |
| `phpmyadmin` | `phpmyadmin/phpmyadmin` | `8081:80` | User `root` / password `root` |

> `Dockerfile` tercantum di `.gitignore`. Pastikan file ini ter-track di Git
> sebelum dipakai build di server lain.

## Verifikasi instalasi

1. Buka `GET /login` — halaman login tampil.
2. Login dengan akun operasional — redirect ke `GET /` (dashboard).
3. Jalankan suite uji (lihat [09-testing.md](09-testing.md)) — **catatan:** folder
   `tests/` belum ada di checkout ini, sehingga `composer test` saat ini gagal
   dengan `Test directory "./tests" not found`:

```bash
composer test   # berhasil setelah folder tests/ dibuat/dipulihkan
```

4. Alternatif cepat tanpa database: jalankan cek yang sama dengan CI —
   `composer validate --no-check-publish` dan `php -l` untuk berkas yang diubah
   (lihat [08-operations.md](08-operations.md#ci-github-actions)).
