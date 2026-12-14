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
cp .env.example .env   # template resmi; isi app.baseURL, database.*, kredensial integrasi
php spark migrate      # HANYA untuk database kosong; lihat catatan di bawah
php spark serve        # atau arahkan DocumentRoot Apache/XAMPP ke public/
```

Akses:

- Web: `http://localhost/sisparGO/public/` (XAMPP) atau URL dari `php spark serve`.
- Login backoffice: `GET /login`.

Akhir baris dinormalisasi ke LF oleh `.gitattributes` (`* text=auto eol=lf`),
jadi checkout di Windows tidak menimbulkan peringatan CRLF. Jangan ubah
`core.autocrlf` per mesin; aturan repo yang berlaku.

## Konfigurasi `.env`

Salin dari template [`.env.example`](../.env.example) — jangan commit `.env` berisi
secret. Template ini memuat key yang benar-benar dibaca kode. `env` (kerangka
CI4) masih ada tetapi sebagian besar barisnya di-comment; `.env.server` tidak
disediakan. Kelompok penting:

| Kelompok | Key | Keterangan |
| --- | --- | --- |
| App | `CI_ENVIRONMENT`, `app.baseURL` | Default XAMPP: `http://localhost/sisparGO/public/` |
| DB | `database.default.*` | hostname, database, username, password, `MySQLi`, port |
| CAPTCHA | `TURNSTILE_SITE_KEY` | Jika form publik memakai Turnstile |
| Throttle | `login.maxAttempts=5`, `login.lockoutMinutes=15` | Batas percobaan login |
| Fitur | `feature.import` | `false` = fitur import (CSV/foto) dinonaktifkan, route 404 |
| Bank | `bankJatim.enabled` (default `false`), `bankJatim.baseUrl`; `partnerId`/`webhookSecret`/`clientId_*`/`clientSecret_*` (commented, diisi saat integrasi aktif) | Integrasi bank **belum aktif** — lihat `app/Config/BankJatim.php` |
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
  - Gejala bila dilewati: `Duplicate column name ...` / `Table ... already exists`
    karena dump sudah memuat objek migrasi tetapi tabel `migrations` tidak
    memuat catatannya.
  - Prosedur: cek `php spark migrate:status`, lalu jalankan
    `php spark migrate:baseline --dry-run` untuk melihat migrasi tertunda.
    Setelah yakin objeknya ada, jalankan `php spark migrate:baseline`
    (meminta konfirmasi; `--exclude=versi1,versi2` untuk melewati versi
    tertentu). Perintah ini hanya mencatat, tidak menjalankan migrasi.
  - Migrasi data jangan dijalankan ulang: `HashLegacyDefaultPasswords` (000009),
    `AddAdminUtamaRole` (000013), `AdaptLegalDocumentsToSispargo` (000014).
    Periksa dampaknya dulu (role pengguna, teks dokumen legal); perintah
    baseline memberi peringatan khusus untuk ketiganya.
- Jangan pakai data produksi di lokal tanpa sanitasi.

## Docker (opsional)

`docker-compose.yml` menyediakan tiga service:

| Service | Image | Port | Keterangan |
| --- | --- | --- | --- |
| `web` | build `Dockerfile` (`php:8.3-apache`) | `8080:80` | Ekstensi `mysqli`, `intl`, `gd`; `mod_rewrite` aktif |
| `db` | `mysql:8` | `3306:3306` | DB `dishub2026`, tuning via `mysql.cnf` |
| `phpmyadmin` | `phpmyadmin/phpmyadmin` | `8081:80` | User `root` / password `root` |

> `Dockerfile` sudah ter-track di Git (tidak lagi diabaikan). Jalankan
> `docker compose up -d --build` setelah menyesuaikan `docker-compose.yml`.

## Verifikasi instalasi

1. Buka `GET /login` — halaman login tampil.
2. Login dengan akun operasional — redirect ke `GET /` (dashboard).
3. Jalankan suite uji (lihat [09-testing.md](09-testing.md)) — 149 test,
   458 assertion; sebagian memakai SQLite fixture, jadi tidak butuh DB MySQL:

```bash
composer test
```

4. Alternatif cepat tanpa database: jalankan cek yang sama dengan CI —
   `composer validate --no-check-publish` dan `php -l` untuk berkas yang diubah
   (lihat [08-operations.md](08-operations.md#ci-github-actions)).
