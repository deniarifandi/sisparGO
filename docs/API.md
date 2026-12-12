# API & Endpoint

Ringkasan endpoint penting. Sumber detail: `app/Config/Routes.php`, [10_ROUTES.md](10_ROUTES.md), [api-potensi-realisasi.md](api-potensi-realisasi.md), [pendaftaran-anggota-api.md](pendaftaran-anggota-api.md).

## Konvensi

- Base URL lokal (XAMPP): `http://localhost/sisparGO/public`
- Response API campuran JSON/plain text tergantung endpoint legacy.
- Endpoint legacy yang dipakai mobile/webhook **harus backward-compatible** selama refactor.

## Auth web (session)

| Method | Path | Auth | Keterangan |
|---|---|---:|---|
| GET | `/login` | No | Form login |
| POST | `/auth/login` | No (CSRF) | Login backoffice |
| POST | `/logout` | Session | Logout |

## Publik

| Method | Path | Keterangan |
|---|---|---|
| GET | `/publicdashboard` | Dashboard publik |
| GET | `/titpar/public` | Data titik parkir publik |
| GET | `/anggota/public` | Data anggota publik (perlu cek sensitivitas data) |
| GET | `/register/*` | Alur pendaftaran publik |
| GET/POST | `/register/progress` | Cek progres pendaftaran |
| GET | `/legal-documents` | Dokumen legal |

## Webhook / Integrasi Bank

| Method | Path | Auth | Keterangan |
|---|---|---|---|
| POST | `/api/v1.0/transfer-va/va-notify` | Signature/filter (target) | Webhook notifikasi pembayaran VA Bank Jatim |

Catatan keamanan: endpoint ini sensitif; implementasi saat ini perlu hardening signature validation (lihat [SECURITY.md](SECURITY.md)).

## API mobile/app (ringkas)

| Method | Path | Auth | Keterangan |
|---|---|---:|---|
| POST | `/api/loginapp` | No | Login app |
| POST | `/api/loginapp/ganti-password-awal` | No | Ganti password awal |
| GET | `/api/listTransaksiApp/{id}` | App auth (existing) | List transaksi |
| GET | `/api/listTagihanApp/{id}` | App auth | Tagihan |
| GET | `/api/detailVaApp/{id}` | App auth | Detail VA |
| GET | `/api/transaksi/va/{va}/potensi-realisasi` | No (existing) | Potensi-realisasi bulanan+tahunan |
| GET | `/api/transaksi/va/{va}/potensi-realisasi/tahunan` | No (existing) | Potensi-realisasi tahunan |
| GET | `/api/profilApp/{id}` | App auth | Profil |
| GET/POST | `/api/kta/perpanjangan/*` | App auth | Perpanjangan KTA |
| POST | `/api/device-token` | `authToken` | Registrasi FCM token |
| GET/POST | `/api/chat/*` | `authToken` | Chat internal |

## API pendaftaran anggota publik

| Method | Path | Keterangan |
|---|---|---|
| POST | `/api/pendaftaran-anggota` | Submit pengajuan (multipart) |
| POST | `/api/pendaftaran-anggota/status` | Cek status (NIK + nomor pengajuan) |
| POST | `/api/pendaftaran-anggota/cek-nik` | Cek NIK |
| POST | `/api/pendaftaran-anggota/perbaikan/data` | Ambil data untuk perbaikan |
| POST | `/api/pendaftaran-anggota/perbaikan` | Submit perbaikan |

Detail payload/response: [pendaftaran-anggota-api.md](pendaftaran-anggota-api.md).

## API potensi realisasi

| Method | Path | Keterangan |
|---|---|---|
| GET | `/api/transaksi/va/{va}/potensi-realisasi?tahun=YYYY` | Rekap bulanan + tahunan |
| GET | `/api/transaksi/va/{va}/potensi-realisasi/tahunan?tahun=YYYY` | Rekap tahunan |

Detail payload/response: [api-potensi-realisasi.md](api-potensi-realisasi.md).

## Endpoint backoffice (contoh)

Semua di bawah umumnya dalam grup `authGuard`:

- `/user/*` (manajemen user)
- `/titpar/*` (titik parkir, anggota penugasan, shift)
- `/anggota/*` (master anggota)
- `/va-owner/*` (VA owner)
- `/potensi/*` (potensi/realisasi/export)
- `/transaksi/*` (transaksi/invoice)
- `/tiket/*` (karcis)
- `/admin/register/*` (verifikasi pendaftaran)

## Catatan kompatibilitas refactor

- Jangan ubah path/method/payload endpoint mobile & webhook tanpa versi/adapter.
- Tambahkan test kontrak untuk JSON response endpoint kritikal.
- Jika menambah auth/signature, sediakan rollout mode (log-only -> enforce) sesuai risiko.
- Dokumentasikan error code/message yang sudah dipakai klien.
