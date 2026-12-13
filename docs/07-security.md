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
- CSRF per-route (bukan global): `POST auth/login`, `POST legal-documents/save`,
  `POST maintenance/git-pull`, `POST user/login-attempts/reset`,
  `POST anggota/password/{id}`, `POST titpar/upload-penunjukan/{id}`, dan
  `POST admin/pendaftaran-anggota/{perbaikan|approve|reject}`. Grup `register`
  dan `POST logout` **tidak** memakai CSRF.
- Pembatasan role dilakukan **inline di controller**, bukan filter. `AuthGuard`
  hanya memeriksa login. Cek role ada di `Home` (reset login attempt dan
  hierarki user), `Potensi` (role ≤ 2), `SystemMaintenance` (role 0),
  `Anggota::resetPassword` (tolak role ≥ 4), dan `Admin\*` (role < 4). Sebagian
  besar route backoffice lain hanya terlindungi `authGuard`.
- Webhook bank: audit log tiap request + verifikasi HMAC-SHA512 bila
  `bankJatim.webhookSecret` diisi; payload hanya dicek keberadaan field wajibnya
  (belum ada validasi format VA/coreReference).

## Batasan trust (wajib dipahami)

| Boundary | Status | Artinya |
| --- | --- | --- |
| `POST /api/v1.0/transfer-va/va-notify` | Tanpa session | Satu-satunya bukti keaslian adalah signature; JANGAN matikan verifikasi di produksi |
| `kendala/*` (Android) | Tanpa token (dinyatakan di Route) | Siapa pun bisa kirim; andalkan verifikasi admin sebelum jadi potongan |
| `kendala/approve\|reject\|updatePotongan`, `kendalaindex`, `kendaladata`, `kendalaadmin`, `kendalaadminsave` | **Di luar `authGuard`** | Keputusan admin (menyetujui/menolak potongan) juga dapat dipanggil tanpa login — risiko tinggi |
| `AuthToken` | Ada token bersama hardcoded | Kompatibilitas client lama (`Q%IOr4V=...` di `AuthToken.php`); siapa pun yang tahu token itu bisa menyamar dengan `client_id` sembarang |
| `POST /api/loginapp` dkk. | Tanpa `authToken` | Desain saat ini: login dulu, lalu endpoint data terbuka per-ID — butuh token (lihat usulan) |
| `maintenance/git-pull` | Di dalam `authGuard` | Tetap sensitif (RCE via pull); batasi role + IP bila perlu |

## Secret dan konfigurasi

- `.env` tidak boleh di-commit. Kredensial bank, `webhookSecret`, dan
  service-account FCM hanya diisi di environment deploy.
- `FCM_SERVICE_ACCOUNT_PATH` harus di luar web root.
- Repo ini menyimpan template `env` (kerangka CI4) dan `.env` lokal
  (di-ignore Git). **`.env.example` dan `.env.server` tidak ada** — jangan
  mengandalkan keduanya; buat `.env` dari `env` lalu isi secret di environment
  deploy.

## Risiko tercatat + mitigasi

1. `webhookSecret` kosong = verifikasi dilewati (mode transisi). Mitigasi:
   wajib isi di staging/produksi; alarm bila request lolos tanpa verifikasi.
2. Upload publik (`register`, `kendala`, `kta/upload`) menyimpan ke
   `public/uploads/` yang langsung dapat diakses web. Mitigasi: validasi
   MIME/ekstensi + batas ukuran di `UploadService`, simpan di luar web root
   atau beri `.htaccess`/deny, dan acak nama berkas.
3. Duplikasi controller memperlebar permukaan audit. Mitigasi: hapus kode mati
   setelah coverage route dipetakan (lihat [10-suggestions](10-suggestions.md)).
4. Data foto ribuan berkas di `public/uploads/` + `sisparGO.zip` di repo.
   Mitigasi: keluarkan dari VCS, backup terpisah, sanitasi data.
5. Endpoint `/api/*` yang dikonsumsi Android mayoritas tanpa token — token
   bocor/tertebak berarti akses data per-ID. Mitigasi prioritas: lihat butir
   P0 di [10-suggestions.md](10-suggestions.md).
6. Tidak ada filter role terpusat. Route backoffice yang tidak punya cek inline
   dapat diakses semua user yang login, termasuk role terendah. Mitigasi:
   terapkan `RoleFilter` dan matriks role yang dinormalisasi.
7. Endpoint keputusan kendala (`kendala/approve|reject|updatePotongan`,
   `kendalaindex`, `kendaladata`, `kendalaadmin`) berada di luar `authGuard`.
   Mitigasi: pindahkan ke grup `authGuard` + role admin.
8. `AuthToken` menerima satu token bersama hardcoded untuk client lama dan
   menyetel `session.user_id` dari `client_id` yang dikirim client. Mitigasi:
   hapus jalur kompatibilitas setelah semua client memakai token per-user.
9. `Admin\MaintenanceController::hashLegacyPasswords` (`GET /admin/maintenance/hash-legacy-passwords`)
   melakukan `UPDATE` ke `dishub_anggota` lewat **GET**, tanpa CSRF, dan hanya
   dibatasi `role < 4` (Admin biasa boleh menjalankan). Password legacy
   `jukirmalang` tertulis hardcoded di kode. Akun anggota baru yang dibuat manual
   (`Anggota::store`) juga diberi password default yang sama. Mitigasi: pindahkan
   ke `POST` + CSRF, batasi ke role 0, buat password awal acak per akun, dan hapus
   kode setelah migrasi selesai.
10. Log webhook VA (`[VA-NOTIFY]`) menyimpan body mentah dan header `X-SIGNATURE`
    ke `writable/logs/`. Body berisi data transaksi, sehingga log perlu dibatasi
    aksesnya dan dirotasi. Mitigasi: kurangi field yang dicatat dan atur retensi log.
