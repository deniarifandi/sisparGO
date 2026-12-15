# 07 — Keamanan (Security)

## Kontrol yang sudah ada (terverifikasi di kode)

- Hash password (`password_verify`; password legacy di-upgrade saat login berhasil).
- Password awal akun anggota baru (manual maupun hasil pendaftaran) dibuat acak
  (`RegistrationAccount::temporaryPassword`) dan wajib diganti saat login
  pertama (`must_change_password = 1`).
- Token API mobile: dibuat acak 64 hex saat login, disimpan per anggota di
  `api_tokens`; diperiksa dengan `php spark security:api-tokens`
  (`--prune` untuk token tidak valid/tanpa anggota).
- Throttle login: maks 5 percobaan / 15 menit (`login.maxAttempts`,
  `login.lockoutMinutes`); pesan error generik anti-enumerasi.
- Session fixation: `session()->regenerate()` saat login dan saat restore
  remember-me.
- Remember-me: cookie `selector:validator`, yang tersimpan hanya
  `sha256(validator)`; format divalidasi regex; expiry dicek; validator
  dirotasi tiap restore (`AuthGuard`, `Home::loginPost`).
- CSRF per-route (bukan global): `POST auth/login`, `POST logout`, seluruh grup
  `register/*`, `POST legal-documents/save`,
  `POST maintenance/git-pull`, `POST user/login-attempts/reset`,
  `POST anggota/password/{id}`,
  `POST titpar/upload-penunjukan/{id}`, dan
  `POST admin/pendaftaran-anggota/{perbaikan|approve|reject}`.
  `POST import/anggota-foto-json` memakai CSRF tetapi fitur import nonaktif.
- Matriks role lewat `RoleFilter`:
  - tulis operasional (`transaksi`, `potensi`, `tiket`, `anggota`, `titpar`,
    `titpargrup`, `va-owner`, `kta`, `admin/*`, kendala admin, impor,
    `api/jatim`) → `role:0,1,2,3`;
  - kelola user (`user/list|data|create|store|userdelete`) → `role:0,1,2`;
    `user/edit` dan `user/update` hanya `authGuard` dengan pembatasan
    `Home::canManageUser`; `user/login-attempts[/reset]` → `role:0`;
  - perubahan potensi (`create|store|edit|update|riwayat/*|delete`) →
    `role:0,1,2`;
  - `admin/pendaftaran-anggota[/detail|/dokumen]` → `role:0,1,2,3`;
  - `maintenance/git-pull` → `role:0`;
  - baca backoffice tetap `authGuard` (role 0–4), kecuali halaman di atas.
- Cek inline yang tersisa hanya aturan data/hierarki: `Home::userdata`,
  `Home::canManageUser`, dan `KtaUploadController::mayUploadFor` (admin atau
  pemilik sesi pendaftaran).
- **Integrasi bank belum aktif.** `bankJatim.enabled = false` (default);
  webhook pembayaran menolak semua request `503` dan `api/jatim/*` butuh
  kredensial. Placeholder ada di `app/Config/BankJatim.php`.
- Webhook bank: audit log tiap request + verifikasi HMAC-SHA512 dengan
  `webhookSecret`; payload divalidasi struktur **dan format** (VA 8–32 digit,
  coreReference ≤ 250, tanggal valid, amount ≥ 0, currency 3 huruf) sebelum
  disimpan. Secret kosong saat `enabled = true` dianggap salah konfigurasi
  (`503`), signature salah `401`.

## Batasan trust (wajib dipahami)

| Boundary | Status | Artinya |
| --- | --- | --- |
| `POST /api/v1.0/transfer-va/va-notify` | Tanpa session; **nonaktif** default | Selama `bankJatim.enabled=false`, request ditolak 503. Saat aktif, bukti keaslian = signature HMAC |
| `kendala/{getvalist,getdata,history,upload}` | `authToken` + kepemilikan ID/VA | Token per-user dari `api_tokens`; ID/VA di luar kepemilikan ditolak 403 |
| `AuthToken` | Token per-user saja | Token bersama legacy sudah dihapus; token harus cocok di tabel `api_tokens` |
| `POST /api/loginapp` dkk. | Tanpa `authToken` | Login dulu, lalu endpoint data per-ID memerlukan token per-user dari `api_tokens` |
| `maintenance/git-pull` | `authGuard` + `role:0` | Tetap sensitif (RCE via pull); batasi IP bila perlu |

## Secret dan konfigurasi

- `.env` tidak boleh di-commit. Kredensial bank, `webhookSecret`, dan
  service-account FCM hanya diisi di environment deploy.
- `FCM_SERVICE_ACCOUNT_PATH` harus di luar web root.
- Template resmi: [`.env.example`](../.env.example) (memuat key yang dibaca
  kode). `env` (kerangka CI4) masih ada; `.env.server` tidak disediakan.

## Risiko tercatat + mitigasi

1. Integrasi bank belum aktif (`enabled = false`): webhook ditolak 503. Sebelum
   mengaktifkan, wajib isi `webhookSecret`; secret kosong saat aktif = 503
   (misconfig). Mitigasi: aktifkan hanya setelah kontrak bank siap dan alarm
   untuk request yang gagal verifikasi.
2. **Upload publik — sudah dimitigasi (2026-12-14).** `register`, `kendala`,
   dan `kta/upload` menyimpan ke `public/uploads/`.
   - `public/uploads/.htaccess` menonaktifkan eksekusi skrip (`RemoveHandler`,
     `RemoveType`, `FilesMatch` deny, `php_flag engine off` bila mod_php).
   - Nama berkas dibuat `UploadService::safeName()`: ekstensi diambil dari MIME
     hasil deteksi isi, bukan ekstensi kiriman klien. Semua jalur upload yang
     menyimpan ke `public/uploads/` memakainya.
   - MIME dan ukuran maksimum tetap divalidasi per jalur.
   - Sisa risiko: `.htaccess` hanya berlaku di Apache; untuk nginx tersedia
     contoh [deploy/nginx-uploads.conf](../deploy/nginx-uploads.conf).
     Memindahkan `uploads/` keluar web root masih usulan
     (lihat [10-suggestions](10-suggestions.md)).
3. Duplikasi controller memperlebar permukaan audit. Mitigasi: hapus kode mati
   setelah coverage route dipetakan (lihat [10-suggestions](10-suggestions.md)).
4. Data foto di `public/uploads/` dan salinan arsip proyek yang mungkin muncul
   lagi. Mitigasi: keluarkan dari VCS, backup terpisah, sanitasi data.
5. ~~**Endpoint `/api/*` tanpa token.**~~ **Selesai**: endpoint per-ID memakai
   `authToken` + cek kepemilikan. Sisa: `loginapp` dan endpoint referensi tetap
   terbuka sesuai desain.
6. ~~**Cek role inline tersebar.**~~ **Selesai (2026-12-14)**: akses rute kini
   memakai `role:` (user, potensi, admin pendaftaran, maintenance, reset
   password). Cek inline yang tersisa hanya aturan data/hierarki
   (`Home::userdata`, `Home::canManageUser`) dan dual-path upload
   (`KtaUploadController::mayUploadFor`). Risiko sisa: route baru tetap harus
   memasang `role:`; `AdminSurfaceAccessTest` mengunci rute utama.
7. **Password legacy `jukirmalang` — kode sudah bersih, data lama masih perlu
   rotasi.** String dihapus dari migrasi `000009` (kini no-op) dan endpoint
   `admin/maintenance/hash-legacy-passwords` beserta controller-nya dihapus
   (2026-12-15). Akun baru dan reset password memakai password acak +
   `must_change_password = 1`.
   - Pemeriksaan database lokal 2026-12-15: **497 dari 498 akun** memiliki
     hash bcrypt yang cocok dengan `jukirmalang`; hanya 1 akun
     `must_change_password = 1`. Akun lama tersebut dapat login dengan
     password legacy sampai dirotasi.
   - Mitigasi wajib: verifikasi juga database produksi; backup tabel
     `dishub_anggota`; ganti password akun terdampak ke password sementara
     acak/terkontrol dalam bentuk hash bcrypt; set `must_change_password = 1`
     untuk akun tersebut; minta pengguna mengganti password saat login.
   - Jangan menulis password sementara atau hash asli ke dokumentasi/commit;
     gunakan prosedur di [08-operations.md](08-operations.md).
8. **Log webhook VA — sudah dimitigasi (2026-12-14).** `[VA-NOTIFY]` tidak
   lagi mencatat body mentah atau `X-SIGNATURE`; yang dicatat hanya
   `signature_present`, `body_bytes`, dan `body_sha256` untuk korelasi.
   Pembersihan log lama dapat dijalankan lewat `php spark logs:prune --days=14`
   (penjadwalan belum dikonfigurasi). `writable/` berada di luar web root dan
   permission-nya dibatasi untuk user proses PHP (lihat
   [08-operations](08-operations.md)).
