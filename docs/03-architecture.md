# 03 — Arsitektur Sistem

## Gaya arsitektur

Monolit MVC CodeIgniter 4: request masuk lewat `public/index.php`, dirutekan di
`app/Config/Routes.php`, ditangani controller di `app/Controllers/`, dengan
lapisan pendukung `Models`, `Libraries`, `Services`, `Helpers`, dan proteksi
`Filters`. Framework dibundel di `system/`.

```text
                    +------------------+
                    |  Browser / App   |
                    |  Android / Bank  |
                    +--------+---------+
                             | HTTP (web + /api/* JSON)
                    +--------v---------+
                    | public/index.php |
                    +--------+---------+
                             |
              +--------------v---------------+
              | app/Config/Routes.php        |
              | + Filters: authGuard,        |
              |   authToken, csrf,           |
              |   cek role inline            |
              +--------------+----------------+
                             |
        +--------------------+--------------------+
        |                    |                    |
  +-----v------+   +---------v--------+   +-------v-------+
  | Controllers|   | Libraries/       |   | Models        |
  | web, admin,|   | Services/Helpers |   | (MySQL/MySQLi)|
  | api, hook  |   | Jatim, WA, FCM,  |   | dishub_*,     |
  |            |   | DataTable, dsb.  |   | users, dsb.   |
  +-----+------+   +------------------+   +---------------+
        |
  +-----v------+
  | Views      |
  | + public/  |
  |   assets   |
  +------------+
```

Aplikasi Android tidak pernah menyentuh blok bawah langsung — ia hanya
memanggil sisi HTTP (`/api/*`). Lihat [00-project-map.md](00-project-map.md).

## Siklus request

1. `public/index.php` bootstrap CI4 (`app/Config/Paths.php`, `Services`, `Filters`).
2. Router mencocokkan path di `Routes.php`. Grup backoffice memakai filter
   `authGuard`; API mobile memakai `authToken`; webhook bank tanpa session.
3. Filter berjalan sebelum controller (`before`). `AuthGuard` menolak session
   kosong dengan redirect ke `base_url('login')`; `AuthToken` menolak request
   tanpa `Authorization: Bearer <token>` yang valid; `RoleFilter` menolak role
   yang tidak ada di argumen route (`role:0,1,2,3`). Pengecekan role inline
   masih tersisa di beberapa controller (lihat bagian Peran di bawah).
4. Controller memanggil model/library/service, lalu me-render view atau JSON.
5. Proteksi CSRF aktif per-route dengan filter `csrf`, bukan global. Route yang
   memakainya: `POST auth/login`, `POST logout`, seluruh grup `register/*`,
   `POST legal-documents/save`, `POST maintenance/git-pull`,
   `POST admin/maintenance/hash-legacy-passwords`,
   `POST user/login-attempts/reset`, `POST anggota/password/{id}`,
   `POST titpar/upload-penunjukan/{id}`, dan
   `POST admin/pendaftaran-anggota/{perbaikan|approve|reject}`.
   `POST import/anggota-foto-json` juga memakai CSRF, tetapi fitur import
   sedang nonaktif.

## Modul dan controller

| Modul | Controller utama | Catatan |
| --- | --- | --- |
| Dashboard/auth web | `Home` | Login, user, dashboard, command center |
| Pendaftaran publik | `RegisterController`, `TitparController`, `AnggotaController`, `KtaController`, `KtaUploadController` | Wizard + verifikasi |
| Verifikasi admin | `Admin/*` (7 controller) | `PendaftaranAnggota`, `Register`, `Titpar`, `Anggota`, `AnggotaPerubahan`, `KtaPerpanjangan`, `Maintenance` |
| Transaksi/tagihan | `Transaksi`, `Potensi`, `VaOwnerController` | CRUD + invoice + ekspor |
| Lapangan | `SisparmaApp`, `Tiket`, `Titpargrup` | Kendala, tiket, penugasan/shift |
| Pembayaran bank | `Sisparma::va_notify`, `JatimController`, `Jatim` | Webhook + inquiry/create VA |
| Mobile API | `SisparmaApp::*App`, `PotensiRealisasiApi`, `PengajuanPendaftaran`, `KtaUploadController` | JSON untuk aplikasi Android |
| Chat | `ChatRoom`, `ChatMessage`, `api/ChatMessage`, `api/DeviceToken` | Web + mobile + push |
| Utilitas | `ImportController`, `LegalDocuments`, `SystemMaintenance`, `AppVersion`, `PublicApi` | Impor (nonaktif), dokumen, maintenance |

Catatan duplikasi: beberapa nama controller tumpang tindih (`Anggota` vs
`AnggotaController`, `Chat` vs `ChatController`, `Titpar` vs
`TitparController`, `Sisparma` vs `SisparmaApp`, `Pengajuan` vs
`PengajuanPendaftaran`). Yang menentukan perilaku adalah route yang terdaftar
di `Routes.php`, bukan nama file. Lihat rencana perapian di
[10-suggestions.md](10-suggestions.md).

## Lapisan pendukung

- **Models** (`app/Models/`, 9): `DishubAnggotaModel`, `DishubTitparModel`,
  `TagihanModel`, `TransaksiModel`, `PotensiModel`, `VaOwnerModel`,
  `RegisterModel`, `RegisterAnggotaModel`, `RegisterTitparModel`.
- **Libraries** (`app/Libraries/`): `Jatim` (VA/SNAP Bank Jatim, nonaktif),
  `Whatsapp` (gateway WA), `DataTable` (tabel server-side),
  `PendaftaranHistory`, `RegistrationAccount`, `DbLock` (kunci baris DB),
  `ApiTokenAudit` (audit token mobile), `MigrationBaseline` (baseline migrasi),
  `SparkRunner` (menjalankan `spark` dari web).
- **Services** (`app/Services/`): `FcmPushService`, `MemberService`,
  `UploadService`, `ChatSendLimiter`.
- **Filters** (`app/Filters/`): `AuthGuard` (session + remember-me),
  `AuthToken` (token Bearer per-user dari `api_tokens`), dan
  `RoleFilter` (argumen `role:0,1,2,3`).
- **Helpers**: `qr_helper`, `terbilang_helper`, `upload_helper`.

## Peran (role)

| Kode | Label UI | Akses |
| ---: | --- | --- |
| 0 | Superadmin | Penuh, termasuk reset pembatasan login |
| 1 | Supervisor | Terbatas hierarki user |
| 2 | Admin Utama | Kelola user level bawah |
| 3 | Admin | Operasional |
| 4 | Pengawas | Pengawasan |

Penegakan: `authGuard` memastikan sudah login; `RoleFilter` membatasi role per
route. Sebagian pengecekan masih inline di controller:

| Lokasi | Aturan |
| --- | --- |
| `Home::resetLoginAttempts`, `Home::loginAttempts` | hanya role 0 (Superadmin) |
| `Home` (kelola user) | daftar user hanya menampilkan role dengan angka lebih besar dari role sendiri; membuat/mengubah user hanya untuk role ≤ 2, dan role yang dipilih tidak boleh lebih tinggi dari role sendiri; akun role 0 hanya bisa diubah oleh role 0 |
| `Potensi` | ubah potensi hanya role ≤ 2 (inline) |
| `SystemMaintenance::gitPull` | hanya role 0 (inline) |
| `Anggota::resetPassword` | ditolak untuk role ≥ 4 |
| `Admin\PendaftaranAnggotaController` | role < 4 (inline + route) |
| `Admin\MaintenanceController` | role 0 (inline + `role:0`) |

Route yang memakai `role:` mengikuti matriks: tulis operasional
`role:0,1,2,3`, kelola user `role:0,1,2`, dan maintenance `role:0`. Baca
backoffice tetap hanya `authGuard` (role 0–4).
