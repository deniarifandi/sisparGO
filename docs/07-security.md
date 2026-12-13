# 07 — Keamanan (Security)

## Kontrol yang sudah ada (terverifikasi di kode)

- Hash password (`password_verify`; migrasi hash ulang password legacy).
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
- Pembatasan role memakai `RoleFilter` (`role:0,1,2,3`) pada route sensitif:
  `legal-documents/save`, `import/anggota-foto-json`,
  `kendalaadmin`, `kendalaadminsave`, `kendala/approve|reject|updatePotongan`,
  dan
  `admin/maintenance/hash-legacy-passwords` (`role:0`). Cek inline tetap ada di
  `Home` (hierarki user), `Potensi` (role ≤ 2), `SystemMaintenance` (role 0),
  `Anggota::resetPassword` (role ≥ 4 ditolak), dan `Admin\*` (role < 4).
  Route backoffice lain masih hanya `authGuard`.
- Webhook bank: audit log tiap request + verifikasi HMAC-SHA512 bila
  `bankJatim.webhookSecret` diisi; payload divalidasi struktur **dan format**
  (VA 8–32 digit, coreReference ≤ 250, tanggal valid, amount ≥ 0, currency 3
  huruf) sebelum disimpan.

## Batasan trust (wajib dipahami)

| Boundary | Status | Artinya |
| --- | --- | --- |
| `POST /api/v1.0/transfer-va/va-notify` | Tanpa session | Satu-satunya bukti keaslian adalah signature; JANGAN matikan verifikasi di produksi |
| `kendala/{getvalist,getdata,history,upload}` (Android) | Tanpa token | Siapa pun bisa kirim; andalkan verifikasi admin sebelum jadi potongan |
| `AuthToken` | Ada token bersama hardcoded | Kompatibilitas client lama (`Q%IOr4V=...` di `AuthToken.php`); siapa pun yang tahu token itu bisa menyamar dengan `client_id` sembarang |
| `POST /api/loginapp` dkk. | Tanpa `authToken` | Desain saat ini: login dulu, lalu endpoint data terbuka per-ID — butuh token (lihat usulan) |
| `maintenance/git-pull` | `authGuard` + role 0 inline | Tetap sensitif (RCE via pull); batasi IP bila perlu |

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
5. Endpoint `/api/*` yang dikonsumsi Android mayoritas tanpa token — token
   bocor/tertebak berarti akses data per-ID. Mitigasi prioritas: lihat butir
   P0 di [10-suggestions.md](10-suggestions.md).
6. Sebagian route backoffice masih hanya `authGuard`, termasuk daftar kendala
   (`kendalaindex`, `kendaladata`). Mitigasi: perluas `role:` ke seluruh route
   backoffice sesuai matriks role.
7. `AuthToken` menerima satu token bersama hardcoded untuk client lama dan
   menyetel `session.user_id` dari `client_id` yang dikirim client. Mitigasi:
   hapus jalur kompatibilitas setelah semua client memakai token per-user.
8. `Admin\MaintenanceController::hashLegacyPasswords`
   (`POST /admin/maintenance/hash-legacy-passwords`) sudah memakai `POST` +
   CSRF + `role:0`, tetapi password legacy `jukirmalang` masih hardcoded, dan
   akun anggota baru (`Anggota::store`) memakai password awal yang sama.
   Mitigasi: password awal acak per akun; hapus kode setelah migrasi selesai.
9. Log webhook VA (`[VA-NOTIFY]`) menyimpan body mentah dan header
   `X-SIGNATURE` ke `writable/logs/`. Body berisi data transaksi, sehingga log
   perlu dibatasi aksesnya dan dirotasi. Mitigasi: kurangi field yang dicatat
   dan atur retensi log.
10. Endpoint `kendala/*` milik aplikasi masih terbuka tanpa token. Mitigasi:
    terapkan `authToken` + cek kepemilikan sebelum aplikasi Android dirilis.
