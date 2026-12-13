# 07 — Keamanan (Security)

## Kontrol yang sudah ada (terverifikasi di kode)

- Hash password (`password_verify`; migrasi hash ulang password legacy).
- Password awal akun anggota baru (manual maupun hasil pendaftaran) dibuat acak
  (`RegistrationAccount::temporaryPassword`) dan wajib diganti saat login
  pertama (`must_change_password = 1`).
- Throttle login: maks 5 percobaan / 15 menit (`login.maxAttempts`,
  `login.lockoutMinutes`); pesan error generik anti-enumerasi.
- Session fixation: `session()->regenerate()` saat login dan saat restore
  remember-me.
- Remember-me: cookie `selector:validator`, yang tersimpan hanya
  `sha256(validator)`; format divalidasi regex; expiry dicek; validator
  dirotasi tiap restore (`AuthGuard`, `Home::loginPost`).
- CSRF per-route (bukan global): `POST auth/login`, `POST logout`, seluruh grup
  `register/*`, `POST legal-documents/save`, `POST import/anggota-foto-json`,
  `POST maintenance/git-pull`, `POST admin/maintenance/hash-legacy-passwords`,
  `POST user/login-attempts/reset`, `POST anggota/password/{id}`,
  `POST titpar/upload-penunjukan/{id}`, dan
  `POST admin/pendaftaran-anggota/{perbaikan|approve|reject}`.
- Matriks role lewat `RoleFilter`:
  - tulis operasional (`transaksi`, `potensi`, `tiket`, `anggota`, `titpar`,
    `titpargrup`, `va-owner`, `kta`, `admin/*`, kendala admin, impor,
    `api/jatim`) → `role:0,1,2,3`;
  - kelola user (`user/store|update|userdelete`) → `role:0,1,2`;
  - `maintenance/git-pull` dan `admin/maintenance/hash-legacy-passwords` →
    `role:0`;
  - baca backoffice tetap `authGuard` (role 0–4).
- Cek inline tetap ada sebagai lapisan kedua di `Home` (hierarki user),
  `Potensi` (role ≤ 2), `SystemMaintenance` (role 0),
  `Anggota::resetPassword` (role ≥ 4 ditolak), dan `Admin\*` (role < 4).
- Webhook bank: audit log tiap request + verifikasi HMAC-SHA512 bila
  `bankJatim.webhookSecret` diisi; payload divalidasi struktur **dan format**
  (VA 8–32 digit, coreReference ≤ 250, tanggal valid, amount ≥ 0, currency 3
  huruf) sebelum disimpan.

## Batasan trust (wajib dipahami)

| Boundary | Status | Artinya |
| --- | --- | --- |
| `POST /api/v1.0/transfer-va/va-notify` | Tanpa session | Satu-satunya bukti keaslian adalah signature; JANGAN matikan verifikasi di produksi |
| `kendala/{getvalist,getdata,history,upload}` | `authToken` + kepemilikan ID/VA | Token per-user dari `api_tokens`; ID/VA di luar kepemilikan ditolak 403 |
| `AuthToken` | Token per-user saja | Token bersama legacy sudah dihapus; token harus cocok di tabel `api_tokens` |
| `POST /api/loginapp` dkk. | Tanpa `authToken` | Login dulu, lalu endpoint data per-ID masih terbuka (butuh token — lihat usulan P0) |
| `maintenance/git-pull` | `authGuard` + `role:0` | Tetap sensitif (RCE via pull); batasi IP bila perlu |

## Secret dan konfigurasi

- `.env` tidak boleh di-commit. Kredensial bank, `webhookSecret`, dan
  service-account FCM hanya diisi di environment deploy.
- `FCM_SERVICE_ACCOUNT_PATH` harus di luar web root.
- Template resmi: [`.env.example`](../.env.example) (memuat key yang dibaca
  kode). `env` (kerangka CI4) masih ada; `.env.server` tidak disediakan.

## Risiko tercatat + mitigasi

1. `webhookSecret` kosong = verifikasi dilewati (mode transisi). Mitigasi:
   wajib isi di staging/produksi; alarm bila request lolos tanpa verifikasi.
2. Upload publik (`register`, `kendala`, `kta/upload`) menyimpan ke
   `public/uploads/` yang langsung dapat diakses web. Mitigasi: validasi
   MIME/ekstensi + batas ukuran di `UploadService`, simpan di luar web root
   atau beri `.htaccess`/deny, dan acak nama berkas.
3. Duplikasi controller memperlebar permukaan audit. Mitigasi: hapus kode mati
   setelah coverage route dipetakan (lihat [10-suggestions](10-suggestions.md)).
4. Data foto di `public/uploads/` dan salinan arsip proyek yang mungkin muncul
   lagi. Mitigasi: keluarkan dari VCS, backup terpisah, sanitasi data.
5. Endpoint `/api/*` yang dikonsumsi Android mayoritas masih tanpa token —
   siapa pun yang tahu ID bisa membaca data per-ID. Mitigasi prioritas: lihat
   butir P0 di [10-suggestions.md](10-suggestions.md).
6. Cek role inline masih tersisa di beberapa controller (lapisan kedua). Risiko:
   aturan tidak seragam bila route baru ditambah tanpa `role:`. Mitigasi:
   pindahkan seluruhnya ke `role:` dan tambah test per route.
7. `Admin\MaintenanceController::hashLegacyPasswords` sudah `POST` + CSRF +
   `role:0`, tetapi password legacy `jukirmalang` masih hardcoded di kode
   migrasi. Mitigasi: hapus setelah semua akun legacy termigrasi.
8. Log webhook VA (`[VA-NOTIFY]`) menyimpan body mentah dan header
   `X-SIGNATURE` ke `writable/logs/`. Body berisi data transaksi, sehingga log
   perlu dibatasi aksesnya dan dirotasi. Mitigasi: kurangi field yang dicatat
   dan atur retensi log.
