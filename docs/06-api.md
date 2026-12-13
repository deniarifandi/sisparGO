# 06 — Katalog API dan Route

Sumber: `app/Config/Routes.php`. `authGuard` = wajib login web;
`authToken` = token aplikasi mobile; `role:0,1,2,3` = batas role;
`csrf` = token CSRF. Kolom "Dipakai Android" menandai kontrak integrasi
dengan aplikasi Android (lihat [00-project-map.md](00-project-map.md)).

## Publik (tanpa login)

| Method + Path | Handler | Dipakai Android |
| --- | --- | --- |
| `GET /login` | `Home::login` | Tidak (web) |
| `POST /auth/login` + csrf | `Home::loginPost` | Tidak (web) |
| `POST /logout` + csrf | `Home::logout` | Tidak (web) |
| `GET /privacypolicy` | `Home::privacypolicy` | Tidak |
| `GET /publicdashboard`, `/titpar/public`, `/anggota/public` | `Home` | Tidak |
| `GET /app` | `AppController::index` | Tidak |
| `/register/*` + csrf | `RegisterController`, `TitparController`, `AnggotaController` | Tidak (wizard web) |
| `kendala/getvalist\|getdata\|history/{id}`, `POST kendala/upload` | `SisparmaApp` | Ya — BELUM bertoken |

## Backoffice (`authGuard`)

| Grup | Contoh path | Handler |
| --- | --- | --- |
| `/` | `/`, `/commandcenter`, `/titpar/count`, `/pendapatanhariini`, `/targetsetoran*` | `Home` |
| `user/*` | `list`, `data`, `create`, `store`, `edit/{id}`, `login-attempts` | `Home` |
| `va-owner/*` | CRUD + `data`, `getaccesstoken`, `get_titpar_anggota` | `VaOwnerController` |
| `transaksi/*` | CRUD + `data`, `invoice`, `send`, `va` | `Transaksi` |
| `potensi/*` | CRUD + `riwayat/*`, `datatagihan`, `realisasi`, `export*` | `Potensi` |
| `tiket/*` | `pesan`, `store`, `histori`, `print` | `Tiket` |
| `anggota/*` | CRUD + `detail*`, `password`, `wilayah/*` | `Anggota` |
| `titpar/*` | CRUD + `manage`, `assign-anggota`, `update-shift`, `surat-penunjukan`, `print-kta` | `Titpar` |
| `titpargrup/*` | CRUD | `Titpargrup` |
| kendala admin | `kendalaindex`, `kendalaadmin*`, `kendala/approve\|reject\|updatePotongan` | `SisparmaApp` (tiga terakhir role-gated) |
| `admin/*` | `pendaftaran-anggota/*`, `register/*`, `titpar/*`, `anggota/*`, `anggota-perubahan/*`, `kta-perpanjangan/*` | `Admin\*` |
| KTA | `kta/registeranggota`, `kta/approve`, `kta/reject`, `kta/penunjukan-upload` | `KtaController`, `KtaUploadController` |
| `chat-room/*` | `data`, `{id}`, `{id}/messages`, `send`, `admin-start` | `ChatRoom`, `ChatMessage` |
| `import*` | `import-csv`, `import/photos`, `import/anggota-foto-json` | `ImportController` |
| `api/jatim/*` | `getaccesstoken`, `create-va`, `inquiry-va` | `JatimController`, `Jatim` |
| `legal-documents` | `index`, `save` (role-gated) | `LegalDocuments` |
| `maintenance/git-pull` | GET form + POST run | `SystemMaintenance` |

## Mobile / pihak ketiga (`/api`, tanpa `authGuard`)

| Method + Path | Handler | Auth |
| --- | --- | --- |
| `POST /api/loginapp`, `POST /api/loginapp/ganti-password-awal` | `Home` | — |
| `GET /api/listTransaksiApp\|listTagihanApp\|detailVaApp/{id}` | `SisparmaApp` | — |
| `GET /api/transaksi/va/{va}/potensi-realisasi[/tahunan]` | `PotensiRealisasiApi` | — |
| `GET /api/detailAnggotaApp\|detailTitparApp\|targetSetoranApp\|kekuranganTagihanApp\|profilApp/{id}` | `SisparmaApp` | — |
| `.../kta/perpanjangan/...`, `POST .../profilApp/{id}/perubahan` | `SisparmaApp` | — |
| `GET /api/ktaAnggotaApp\|ktaProfilApp/{id}` | `Titpar` | — |
| `POST /api/pendaftaran-anggota`, `/cek-nik`, `/status`, `/perbaikan*` | `PengajuanPendaftaran` | — |
| `POST /api/upload/{jenis}`, `/api/upload/{kesanggupan,keberatan,denah,kk,berita_acara,penunjukan}` | `KtaUploadController` | — |
| `GET /api/wilayah/*` | `Anggota` | — (data referensi) |
| `GET /api/app/version`, `GET /api/legal-documents` | `AppVersion`, `LegalDocuments` | — |
| `POST /api/device-token`, `/api/chat/*` | `api\DeviceToken`, `api\ChatMessage`, `ChatRoom` | `authToken` |
| `POST /api/v1.0/transfer-va/va-notify` | `Sisparma::va_notify` | signature bank (5.5) |

## Konvensi respons

- Web: redirect + flashdata (`error`/sukses) atau view.
- JSON sukses API: `{"status":"success","data":{...}}` (rekap potensi) atau
  `{"status":true/false,...}` (login app).
- JSON error webhook bank: `{"responseCode":"...","responseMessage":"..."}`.
- Error role: 401 (belum login) / 403 (role ditolak); `GET` biasa di-redirect
  ke `/` dengan pesan error.
- Setiap perubahan kontrak `/api/*` wajib sinkron dengan aplikasi Android
  (lihat aturan di [00-project-map.md](00-project-map.md)).
