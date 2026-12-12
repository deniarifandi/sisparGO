# Arsitektur Sistem (As-Is)

Dokumen ini memetakan arsitektur **yang saat ini berjalan** (bukan target ideal). Target refactor ada di [REFACTOR_PLAN.md](REFACTOR_PLAN.md).

## Gambaran

sisparGO adalah aplikasi monolit CI4 dengan pola campuran:
- **Web backoffice** (session `isLoggedIn`, filter `authGuard`)
- **Portal publik** (pendaftaran/progress/KTA)
- **API/mobile endpoint** (`/api/*`, sebagian tanpa session, sebagian token)
- **Webhook bank** (callback VA Bank Jatim)
- **Integrasi eksternal**: Bank Jatim, WhatsApp gateway, FCM, Turnstile

## Peta modul

```text
[Browser Backoffice] --session/authGuard--> [Controllers + Views]
[Portal Publik] --------------------------> [Register/KTA Controllers]
[Mobile App] --------token/session-like---> [/api/* Controllers]
[Bank Jatim] --------webhook POST---------> [Sisparma::va_notify]
                                               |
                                               +--> Models/DB (Query Builder)
                                               +--> Libraries (Jatim/Whatsapp/DataTable)
                                               +--> writable/uploads, logs
```

## Komponen utama

### 1. Routing
- Sumber: `app/Config/Routes.php`.
- Kelompok besar:
  - Public: login, register, public dashboard, legal docs, sebagian endpoint kendala.
  - Protected (`authGuard`): dashboard, master data, potensi, transaksi, tiket, verifikasi admin, import/maintenance.
  - API/webhook: `/api/*`, termasuk `POST /api/v1.0/transfer-va/va-notify`.

### 2. Auth & session
- `AuthGuard` (`app/Filters/AuthGuard.php`): cek session `isLoggedIn`, restore remember-me cookie `sisparma_remember` via tabel `auth_remember_tokens`.
- Login web: `Home::login/loginPost`, password `password_verify`, throttle berbasis tabel `auth_login_attempts`.
- Session keys: `user_id`, `username`, `role`, `nama`, `isLoggedIn`.
- Login app/mobile: endpoint API terpisah (`Home::loginApp` / alur akun anggota).

### 3. Domain utama (as-is)

| Domain | Controller utama (indikatif) | Tabel utama |
|---|---|---|
| User/admin | `Home` (user*), `SystemMaintenance` | `users`, `auth_*` |
| Titik parkir | `Titpar`, `TitparController` | `dishub_titpar`, `dishub_titpargrup`, `kelurahan`, `retritype` |
| Anggota/jukir | `Anggota`, `AnggotaController` | `dishub_anggota` |
| VA | `VaOwnerController`, `Jatim/JatimController` | `va_owner` |
| Potensi/realisasi | `Potensi`, `PotensiRealisasiApi` | `potensi`, `transaksi`, `kendala` |
| Transaksi/webhook | `Transaksi`, `Sisparma` | `transaksi`, `dump_transaksi` |
| Kendala | `SisparmaApp` | `kendala` |
| Pendaftaran/KTA | `Register*`, `Kta*`, `Pendaftaran*`, `Pengajuan*` | `register*`, `pengajuan_pendaftaran_*` |
| Karcis | `Tiket` | `tiket` |
| Chat/device | `Chat*`, `api\DeviceToken`, `api\ChatMessage` | `chat_*`, device token table |
| Dokumen legal | `LegalDocuments` | `legal_documents` |

> Nama controller bersifat indikatif; beberapa domain punya duplikasi/varian legacy.

## Alur bisnis kunci

### A. Login backoffice
1. User buka `/login`.
2. `Home::loginPost` cek throttle, cari user, `password_verify`.
3. Set session + optional remember token.
4. Redirect dashboard.

### B. Pendaftaran jukir/KTA
1. Pemohon isi form publik (`/register/*`) + upload dokumen.
2. Data masuk tabel pendaftaran/pengajuan.
3. Admin verifikasi/beri catatan/minta perbaikan/approve.
4. Approval dapat menghasilkan data anggota/akun/SK sesuai alur modul.

### C. Setoran VA (webhook Bank Jatim)
1. Bank Jatim POST ke `/api/v1.0/transfer-va/va-notify`.
2. Payload diproses (`Sisparma::va_notify`), cek idempotency `coreReferenceNo`.
3. Simpan ke `transaksi` (atau `dump_transaksi` bila duplikat).
4. Trigger notifikasi (WhatsApp) bila konfigurasi tersedia.

### D. Potensi vs realisasi
1. Admin set potensi harian per VA/titik.
2. Sistem hitung target periode (hari/bulan/tahun).
3. Realisasi diambil dari `transaksi`; potongan dari `kendala` approved.
4. Ditampilkan di dashboard/laporan/API.

## Integrasi eksternal

- **Bank Jatim**: library `App\Libraries\Jatim*` (token/signature/inquiry/create VA) + webhook controller.
- **WhatsApp**: `App\Libraries\Whatsapp` untuk notifikasi.
- **FCM**: token device + service account (`FCM_*` env).
- **Turnstile**: site key env.

## Pola kode (observasi)

- Banyak query builder langsung di controller (`$this->db->table(...)`).
- Sebagian business rule berada di controller (fat controller).
- Ada duplikasi controller/file backup (`*-Copy.php`, varian lama) — sumber debt.
- Response campuran HTML view dan JSON API.

## Batasan arsitektur saat ini

- Belum ada service layer konsisten.
- Keamanan webhook/route perlu hardening (lihat [SECURITY.md](SECURITY.md)).
- Skema DB legacy punya ketidakkonsistenan penamaan/relasi (lihat [DATABASE.md](DATABASE.md)).
- Kontrak API mobile perlu diperlakukan sebagai backward-compat saat refactor.

## Arah target (ringkas)

Target bertahap: Controller tipis -> Service/Domain -> Model/Repository, dengan auth/RBAC eksplisit, validasi input terpusat, dan test karakterisasi. Detail: [REFACTOR_PLAN.md](REFACTOR_PLAN.md).
