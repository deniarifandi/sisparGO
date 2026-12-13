# sisparGO / dishub2026

Sistem informasi pengelolaan retribusi parkir Dinas Perhubungan (Dishub) Kota Malang. Aplikasi ini mencakup backoffice admin, portal pendaftaran publik, API mobile/webhook, serta modul pelaporan potensi-realisasi setoran.

> Nama repo/folder: `sisparGO` (legacy codebase: `dishub2026` / SISPARMA). Project ini sedang memasuki fase **refactor**.

## Ruang lingkup fitur

- **Autentikasi & manajemen user**: login web, role-based access, reset pembatasan login.
- **Master data**: titik parkir (`dishub_titpar`), anggota/koordinator jukir (`dishub_anggota`), penugasan & shift (`dishub_titpargrup`), VA owner.
- **Potensi & realisasi**: target potensi harian/bulanan/tahunan, rekap transaksi VA, selisih/kurang setor.
- **Integrasi Bank Jatim (SNAP/VA)**: inquiry/create VA (helper) dan webhook notifikasi pembayaran VA.
- **Operasional lapangan**: kendala/dispensasi setoran + bukti foto, distribusi karcis/tiket fisik.
- **Pendaftaran publik**: pendaftaran/perpanjangan KTA jukir, unggah dokumen, verifikasi admin, penerbitan akun.
- **Dashboard/command center**: ringkasan pendapatan, peta titik parkir, statistik kecamatan.
- **API mobile/app**: login app, profil/KTA, transaksi/tagihan, perpanjangan KTA, pengajuan pendaftaran anggota, chat/token device.
- **Notifikasi**: WhatsApp gateway dan push token (FCM/service account).

## Tech stack

- **Backend**: PHP `^8.1` (runtime dev: 8.2.x), CodeIgniter 4 (`system/` bundled).
- **Database**: MySQL/MariaDB (`MySQLi`), nama DB mengikuti `.env` (lokal saat ini `sispargo`; legacy/deployment lain bisa `dishub2026`).
- **Frontend**: Bootstrap 5, DataTables, Leaflet (peta), asset lokal/CDN.
- **Integrasi**: Bank Jatim VA/SNAP, WhatsApp gateway, Cloudflare Turnstile, Dompdf, Endroid QR Code.
- **Testing**: PHPUnit (`phpunit.xml.dist`).
- **Container (opsional)**: `docker-compose.yml` (web + mysql + phpmyadmin).

Lihat detail: [`docs/ARSITEKTUR_SISTEM.md`](docs/ARSITEKTUR_SISTEM.md) dan [`docs/SETUP.md`](docs/SETUP.md).

## Struktur direktori

```text
app/
  Config/         Konfigurasi CI4, Routes, Filters, Database
  Controllers/    HTTP controllers (web, admin, API, webhook)
  Models/         Model data
  Filters/        Auth guard/filter
  Libraries/      Integrasi/utility (Bank Jatim, WhatsApp, DataTable, dll.)
  Views/          Tampilan backoffice/publik
  Database/       Migrations & seeds
public/           Document root (index.php, assets)
docs/             Dokumentasi proyek & audit legacy
tests/            PHPUnit + test manual
writable/         Cache/log/session/upload runtime
vendor/           Dependency Composer
```

## Quick start (lokal/XAMPP)

1. **Prasyarat**: PHP 8.1+ (ekstensi `intl`, `mbstring`, `mysqli`/`mysqlnd`, `curl`, `json`), MySQL/MariaDB, Composer.
2. **Install dependency**:
   ```bash
   composer install
   ```
3. **Siapkan environment**:
   - Salin `.env.example` menjadi `.env`.
   - Isi `app.baseURL`, koneksi `database.default.*`, dan kredensial integrasi yang dipakai.
4. **Siapkan database**:
   - Buat database sesuai `.env` (contoh legacy: `dishub2026`; lokal bisa `sispargo`).
   - Jalankan migrasi:
     ```bash
     php spark migrate
     ```
   - Jika memakai dump yang skemanya sudah ada, ikuti prosedur baseline migrasi di [docs/DATABASE.md](docs/DATABASE.md) — jangan jalankan `migrate` langsung.
   - Untuk data existing/produksi, gunakan dump/restore sesuai prosedur internal (jangan pakai data produksi di lokal tanpa sanitasi).
5. **Jalankan aplikasi**:
   - Apache/XAMPP: arahkan DocumentRoot ke folder `public/`.
   - Atau built-in/CI4 serve:
     ```bash
     php spark serve
     ```
6. **Akses**:
   - Web: `http://localhost/sisparGO/public/` (XAMPP) atau URL dari `php spark serve`.
   - Login backoffice: `/login`.

Panduan lengkap: [`docs/SETUP.md`](docs/SETUP.md).

## Konfigurasi environment

Gunakan `.env` (jangan commit). Template: [`.env.example`](.env.example).

Kelompok konfigurasi penting:
- `CI_ENVIRONMENT`, `app.baseURL`
- `database.default.*`
- `TURNSTILE_SITE_KEY` (CAPTCHA, jika aktif)
- `bankJatim.*` (client/secret/partner/webhook)
- `login.maxAttempts`, `login.lockoutMinutes`
- `FCM_PROJECT_ID`, `FCM_SERVICE_ACCOUNT_PATH`

## Role akses (backoffice)

Kode role saat ini (berdasarkan implementasi `Home`/view user):

| Kode | Label UI | Catatan |
|---:|---|---|
| 0 | Superadmin | Akses penuh, kelola pembatasan login |
| 1 | Supervisor | Dibatasi hierarki user |
| 2 | Admin Utama | Kelola user level bawah |
| 3 | Admin | Operasional |
| 4 | Pengawas | Akses pengawasan |

> Dokumen audit lama mencatat model role 0-3; lihat [`docs/ROLE_DAN_AKSES.md`](docs/ROLE_DAN_AKSES.md) untuk pemetaan aktual dan rencana normalisasi saat refactor.

## Endpoint penting

- Web login: `GET /login`, `POST /auth/login`, `POST /logout`
- Dashboard: `GET /`, `GET /commandcenter`, `GET /publicdashboard`
- Webhook Bank Jatim: `POST /api/v1.0/transfer-va/va-notify` (tanpa auth session; untuk integrasi bank)
- API app/mobile: grup `/api/*` (login app, transaksi/tagihan, potensi-realisasi, KTA, chat, device token)
- Pendaftaran publik: `/register/*`

Detail: [`docs/API.md`](docs/API.md) dan [`docs/ARSITEKTUR_SISTEM.md`](docs/ARSITEKTUR_SISTEM.md).

## Testing

```bash
composer test
# atau
vendor/bin/phpunit
```

Baseline 2026-12-13: 61 test / 114 assertion, semua lulus. Detail suite, cakupan, dan gap: [`docs/TESTING.md`](docs/TESTING.md).

Ada juga skrip uji manual di `tests/manual/` untuk skenario DB-heavy (environment-specific; tidak dijalankan otomatis).

## Dokumentasi

Indeks dokumentasi: [`docs/README.md`](docs/README.md).

Dokumen utama untuk refactor:
- [`docs/SETUP.md`](docs/SETUP.md) — setup lokal/deploy
- [`docs/ARSITEKTUR_SISTEM.md`](docs/ARSITEKTUR_SISTEM.md) — peta modul & alur
- [`docs/DATABASE.md`](docs/DATABASE.md) — ringkasan skema & catatan migrasi
- [`docs/SECURITY.md`](docs/SECURITY.md) — risiko & hardening
- [`docs/REFACTOR_PLAN.md`](docs/REFACTOR_PLAN.md) — rencana kerja refactor
- [`docs/ROLE_DAN_AKSES.md`](docs/ROLE_DAN_AKSES.md) — matriks role

Dokumen `docs/01`-`docs/24` adalah **audit legacy/recreate blueprint**; tetap dipertahankan sebagai referensi historis.

## Catatan refactor (awal)

Prioritas awal sebelum ubah perilaku bisnis:
1. Baseline perilaku & dokumentasi (done di folder `docs/`).
2. Amankan konfigurasi/secret dan boundary auth/webhook.
3. Rapikan duplikasi controller/dead code secara bertahap.
4. Pindahkan business logic ke service layer + tambah test karakterisasi.

Lihat [`docs/REFACTOR_PLAN.md`](docs/REFACTOR_PLAN.md).

## Lisensi

Kode framework CI4 mengikuti lisensi upstream MIT (`LICENSE`). Ketentuan lisensi kode bisnis internal mengikuti kebijakan pemilik proyek.
