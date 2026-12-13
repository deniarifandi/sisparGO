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
   tanpa `Authorization: Bearer <token>` yang valid. **Tidak ada `RoleFilter`
   global** — pengecekan role dilakukan manual di dalam controller tertentu
   (lihat bagian Peran di bawah).
4. Controller memanggil model/library/service, lalu me-render view atau JSON.
5. Proteksi CSRF aktif per-route dengan filter `csrf`, bukan global. Route yang
   memakainya: `POST auth/login`, `POST legal-documents/save`,
   `POST maintenance/git-pull`, `POST user/login-attempts/reset`,
   `POST anggota/password/{id}`, `POST titpar/upload-penunjukan/{id}`, dan
   `POST admin/pendaftaran-anggota/{perbaikan|approve|reject}`. **Grup
   `register` dan `POST logout` tidak memakai CSRF.**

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
| Utilitas | `ImportController`, `LegalDocuments`, `SystemMaintenance`, `AppVersion`, `PublicApi` | Impor, dokumen, maintenance |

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
- **Libraries** (`app/Libraries/`): `Jatim` (VA/SNAP Bank Jatim), `Whatsapp`
  (gateway WA), `DataTable` (tabel server-side), `PendaftaranHistory`,
  `RegistrationAccount`.
- **Services** (`app/Services/`): `FcmPushService`, `MemberService`,
  `UploadService`, `ChatSendLimiter`.
- **Filters** (`app/Filters/`): `AuthGuard` (session + remember-me) dan
  `AuthToken` (token Bearer API mobile, termasuk token legacy bersama).
  Tidak ada filter role.
- **Helpers**: `qr_helper`, `terbilang_helper`, `upload_helper`.

## Peran (role)

| Kode | Label UI | Akses |
| ---: | --- | --- |
| 0 | Superadmin | Penuh, termasuk reset pembatasan login |
| 1 | Supervisor | Terbatas hierarki user |
| 2 | Admin Utama | Kelola user level bawah |
| 3 | Admin | Operasional |
| 4 | Pengawas | Pengawasan |

Penegakan: `authGuard` hanya memastikan sudah login — **tidak membatasi role**.
Pembatasan role dilakukan inline di controller, tidak seragam:

| Lokasi | Aturan |
| --- | --- |
| `Home::resetLoginAttempts`, `Home::loginAttempts` | hanya role 0 (Superadmin) |
| `Home` (kelola user) | daftar user hanya menampilkan role dengan angka lebih besar dari role sendiri; membuat/mengubah user hanya untuk role ≤ 2, dan role yang dipilih tidak boleh lebih tinggi dari role sendiri; akun role 0 hanya bisa diubah oleh role 0 |
| `Potensi` | ubah potensi hanya role ≤ 2 |
| `SystemMaintenance::gitPull` | hanya role 0 |
| `Anggota::resetPassword` | ditolak untuk role ≥ 4 |
| `Admin\PendaftaranAnggotaController` | role < 4 |
| `Admin\MaintenanceController` | role < 4 |

Audit lama mencatat model 0–3; kode kini memuat role 4. Karena belum ada filter
terpusat, route backoffice lain hanya terlindungi `authGuard` (semua role yang
login bisa mengakses). Normalisasi matriks ada di usulan refactor
([10-suggestions.md](10-suggestions.md)).
