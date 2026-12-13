# 06 — Katalog API dan Route

Sumber: `app/Config/Routes.php`. `authGuard` = wajib login web;
`authToken` = token Bearer aplikasi mobile; `csrf` = token CSRF.
**Tidak ada filter `role:`** — pembatasan role dicek inline di dalam controller
tertentu (lihat [03-architecture.md](03-architecture.md#peran-role)). Kolom
"Dipakai Android" menandai kontrak integrasi dengan aplikasi Android
(lihat [00-project-map.md](00-project-map.md)).

## Publik (tanpa login)

| Method + Path | Handler | Dipakai Android |
| --- | --- | --- |
| `GET /login` | `Home::login` | Tidak (web) |
| `POST /auth/login` + csrf | `Home::loginPost` | Tidak (web) |
| `POST /logout` (**tanpa csrf**) | `Home::logout` | Tidak (web) |
| `GET /privacypolicy` | `Home::privacypolicy` | Tidak |
| `GET /legal-documents` | `LegalDocuments::index` | Tidak |
| `POST /legal-documents/save` + csrf | `LegalDocuments::save` | Tidak |
| `GET /publicdashboard`, `/titpar/public`, `/anggota/public` | `Home` | Tidak |
| `GET /whatsapp` | `whatsapp::send` — **controller tidak ada (route rusak)** | Tidak |
| `GET /app` | `AppController::index` | Tidak |
| `GET/POST /import/anggota-foto-json`, `GET .../hasil` | `ImportController` | Tidak |
| `/register/*` (**tanpa csrf**) | `RegisterController`, `TitparController`, `AnggotaController` | Tidak (wizard web) |
| `kendala/getvalist\|getdata\|history/{id}`, `POST kendala/upload` | `SisparmaApp` | Ya — BELUM bertoken |
| `POST kendala/approve\|reject\|updatePotongan`, `kendalaindex`, `kendaladata`, `kendalaadmin`, `kendalaadminsave` | `SisparmaApp` | Tidak — keputusan admin, tetapi **BELUM di `authGuard`** |

> Catatan keamanan: seluruh grup `kendala/*` berada di luar grup `authGuard`.
> Baik endpoint Android maupun endpoint keputusan admin dapat dipanggil tanpa
> login. Lihat [07-security.md](07-security.md).

## Backoffice (`authGuard`)

Semua route di bawah wajib login, tetapi **hanya sebagian** yang punya cek role
inline. Yang tidak punya cek role dapat diakses semua user yang sudah login.

| Grup | Contoh path | Handler |
| --- | --- | --- |
| `/` | `/`, `/commandcenter`, `/titpar/count`, `/pendapatanhariini`, `/targetsetoran*`, `/getpotensicek` | `Home` |
| `user/*` | `list`, `data`, `create`, `store`, `edit/{id}`, `login-attempts`, `login-attempts/reset` | `Home` (cek role inline) |
| `va-owner/*` | CRUD + `data`, `getaccesstoken`, `get_titpar_anggota`, `other-titpar` | `VaOwnerController` |
| `transaksi/*` | CRUD + `data`, `invoice`, `send`, `va`, `gettransaksibulanan` | `Transaksi` |
| `potensi/*` | CRUD + `riwayat/*`, `datatagihan`, `realisasi`, `export*` | `Potensi` (ubah = role ≤ 2) |
| `tiket/*` | `pesan`, `store`, `histori`, `print` | `Tiket` |
| `anggota/*` | CRUD + `detail*`, `password`, `wilayah/*` | `Anggota` (reset password = role < 4) |
| `titpar/*` | CRUD + `manage`, `assign-anggota`, `update-shift`, `surat-penunjukan`, `print-kta`, `add-koordinator`, `add-anggota`, `search-*`, `remove-*`, `change-coordinator`, `replace-koordinator`, `make-koordinator` | `Titpar` |
| `titpargrup/*` | CRUD | `Titpargrup` |
| `admin/*` | `pendaftaran-anggota/*`, `register/*`, `titpar/*`, `anggota/*`, `anggota-perubahan/*`, `kta-perpanjangan/*`, `maintenance/hash-legacy-passwords` | `Admin\*` (7 controller) |
| KTA | `kta/data`, `kta/registeranggota`, `kta/approve`, `kta/reject`, `kta/penunjukan-upload` | `Admin\RegisterController`, `KtaController`, `KtaUploadController` |
| `perijinan` | `/perijinan` | `RegisterController::admin` |
| `preview/penunjukan/{any}` | — | `PreviewController` — **file controller tidak ada (route rusak)** |
| `chat-room/*` | `data`, `{id}`, `{id}/messages`, `send`, `new`, `admin-start`, `search-client` | `ChatRoom`, `ChatMessage` |
| `import*` | `GET /import`, `POST import-csv`, `GET import/photos`, `GET import/sync-anggota-foto` | `ImportController` |
| `api/jatim/*` | `getaccesstoken`, `signatureaccesstoken`, `getsignature`, `create-va`, `inquiry-va` | `JatimController`, `Jatim` |
| `maintenance/git-pull` | GET form + POST run (+ csrf) | `SystemMaintenance` (cek role 0) |

`updatingberita/{id}` dan `sendupdate/{id}/{tipe}` juga berada di backoffice
(`VaOwnerController`).

## Mobile / pihak ketiga (`/api`, tanpa `authGuard`)

| Method + Path | Handler | Auth |
| --- | --- | --- |
| `POST /api/loginapp`, `POST /api/loginapp/ganti-password-awal` | `Home` | — |
| `GET /api/listTransaksiApp/{id}`, `GET /api/listTagihanApp/{id}`, `GET /api/detailVaApp/{id}` | `SisparmaApp` | — (ID wajib numerik) |
| `GET /api/transaksi/va/{va}/potensi-realisasi[/tahunan]` (`{va}` angka) | `PotensiRealisasiApi` | — |
| `GET /api/detailAnggotaApp/{id}`, `detailTitparApp/{id}`, `targetSetoranApp/{id}`, `kekuranganTagihanApp/{id}`, `profilApp/{id}`, `anggotaAktifApp` | `SisparmaApp` | — |
| `GET /api/kta/perpanjangan/{id}`, `GET .../{id}/members`, `GET .../{id}/status`, `POST /api/kta/perpanjangan/{id}` | `SisparmaApp` | — |
| `GET/POST /api/profilApp/{id}/perubahan` | `SisparmaApp` | — |
| `GET /api/ktaAnggotaApp/{id}`, `GET /api/ktaProfilApp/{id}` | `Titpar` | — |
| `POST /api/pendaftaran-anggota`, `/cek-nik`, `/status`, `/perbaikan`, `/perbaikan/data` | `PengajuanPendaftaran` | — |
| `POST /api/upload/{jenis}`, `/api/upload/{kesanggupan,keberatan,denah,kk,berita_acara,penunjukan}` | `KtaUploadController` | — |
| `GET /api/wilayah/*` | `Anggota` | — (data referensi) |
| `GET /api/app/version`, `GET /api/legal-documents` | `AppVersion`, `LegalDocuments` | — |
| `POST /api/device-token`, `POST /api/chat/start`, `GET /api/chat/unread[/{id}]`, `GET /api/chat/{id}/messages`, `POST /api/chat/send` | `api\DeviceToken`, `api\ChatMessage`, `ChatRoom` | `authToken` |
| `POST /api/v1.0/transfer-va/va-notify` | `Sisparma::va_notify` | signature bank (5.5) |

## Konvensi respons

- Web: redirect + flashdata (`error`/sukses) atau view.
- JSON sukses API: `{"status":"success","data":{...}}` (rekap potensi) atau
  `{"status":true/false,...}` (login app).
- JSON error webhook bank: `{"responseCode":"...","responseMessage":"..."}`.
- Error role: tidak ada filter global. Controller yang punya cek inline
  mengembalikan 403 JSON atau redirect dengan pesan error; route lain hanya
  mensyaratkan login (`authGuard`).
- Setiap perubahan kontrak `/api/*` wajib sinkron dengan aplikasi Android
  (lihat aturan di [00-project-map.md](00-project-map.md)).
