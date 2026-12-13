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
- CSRF pada form web: grup `register`, `auth/login`, `logout`, dan POST admin
  sensitif.
- `RoleFilter`: menolak 401 (tanpa session) / 403 (role tidak diizinkan);
  `GET` biasa di-redirect, AJAX/JSON dapat status code.
- Webhook bank: audit log tiap request + verifikasi HMAC-SHA512 bila
  `bankJatim.webhookSecret` diisi; payload divalidasi struktur dan format.

## Batasan trust (wajib dipahami)

| Boundary | Status | Artinya |
| --- | --- | --- |
| `POST /api/v1.0/transfer-va/va-notify` | Tanpa session | Satu-satunya bukti keaslian adalah signature; JANGAN matikan verifikasi di produksi |
| `kendala/*` (Android) | Tanpa token (dinyatakan di Route) | Siapa pun bisa kirim; andalkan verifikasi admin sebelum jadi potongan |
| `POST /api/loginapp` dkk. | Tanpa `authToken` | Desain saat ini: login dulu, lalu endpoint data terbuka per-ID — butuh token (lihat usulan) |
| `maintenance/git-pull` | Di dalam `authGuard` | Tetap sensitif (RCE via pull); batasi role + IP bila perlu |

## Secret dan konfigurasi

- `.env` tidak boleh di-commit. Kredensial bank, `webhookSecret`, dan
  service-account FCM hanya diisi di environment deploy.
- `FCM_SERVICE_ACCOUNT_PATH` harus di luar web root.
- Di repo ini ada salinan env environment-spesifik (`env`, `.env`,
  `.env.server`, `.env.example`) — pastikan hanya `.env.example` yang jadi
  template publik.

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
