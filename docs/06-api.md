# 06 — Katalog API dan Route

Kontrak mesin untuk aplikasi Android: [openapi.yaml](openapi.yaml).
Sumber: `app/Config/Routes.php`. `authGuard` = wajib login web;
`authToken` = token Bearer aplikasi mobile; `csrf` = token CSRF;
`role:` = `RoleFilter` dengan daftar role yang diizinkan.
Seluruh tabel "Mobile / pihak ketiga" di bawah adalah kontrak integrasi dengan
aplikasi Android (lihat [00-project-map.md](00-project-map.md)).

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
| `POST /register/save-catatan` (**authGuard**) | `KtaController::saveCatatan` | Tidak (admin) |

> Catatan: endpoint `kendala/*` milik aplikasi kini memakai `authToken` dan
> pemeriksaan kepemilikan (lihat tabel mobile). Endpoint keputusan admin ada di
> `authGuard` + `role:0,1,2,3`. Lihat [07-security.md](07-security.md).

## Backoffice (`authGuard`)

Semua route di bawah wajib login. Sebagian juga memakai `role:`; sisanya hanya
mensyaratkan login.

| Grup | Contoh path | Handler |
| --- | --- | --- |
| `/` | `/`, `/commandcenter`, `/titpar/count`, `/pendapatanhariini`, `/targetsetoran*`, `/getpotensicek` | `Home` |
| `user/*` | `list`, `data`, `create`, `store`, `userdelete/{id}` (`role:0,1,2`), `login-attempts[/reset]` (`role:0`); `edit/{id}` dan `update/{id}` terbuka untuk profil sendiri, hak atas user lain dicek `canManageUser` | `Home` (+ hierarki inline) |
| `va-owner/*` | CRUD + `data`, `getaccesstoken`, `get_titpar_anggota`, `other-titpar` | `VaOwnerController` |
| `transaksi/*` | CRUD + `data`, `invoice`, `send`, `va`, `gettransaksibulanan` | `Transaksi` |
| `potensi/*` | CRUD + `riwayat/*`, `datatagihan`, `realisasi`, `export*` | `Potensi` (ubah = role ≤ 2) |
| `tiket/*` | `pesan`, `store`, `histori`, `print` | `Tiket` |
| `anggota/*` | CRUD + `detail*`, `password` (+csrf), `wilayah/*` | `Anggota` (reset password = role < 4) |
| `titpar/*` | CRUD + `manage`, `assign-anggota`, `update-shift`, `surat-penunjukan`, `print-kta`, `add-koordinator`, `add-anggota`, `search-*`, `remove-*`, `change-coordinator`, `replace-koordinator`, `make-koordinator` | `Titpar` |
| `titpargrup/*` | CRUD | `Titpargrup` |
| `legal-documents` | `GET /legal-documents`, `POST save` (+csrf, `role:0,1,2,3`) | `LegalDocuments` |
| `app-version` | `GET /app-version`, `POST save` (+csrf, `role:0,1,2,3`) | `AppVersion` — kelola manifest versi Android di tabel `app_version` |
| `kendala` (admin) | `GET kendalaindex`, `POST kendaladata`, `GET kendalaadmin` + `POST kendalaadminsave` (`role:0,1,2,3`), `POST kendala/approve\|reject\|updatePotongan` (`role:0,1,2,3`) | `SisparmaApp` |
| `admin/*` | `pendaftaran-anggota/*`, `register/*`, `titpar/*`, `anggota/*`, `anggota-perubahan/*`, `kta-perpanjangan/*` (`hash-legacy-passwords` sudah dihapus) | `Admin\*` (6 controller) |
| KTA | `kta/data`, `kta/registeranggota`, `kta/approve`, `kta/reject` | `Admin\RegisterController`, `KtaController` |
| `perijinan` | `/perijinan` | `RegisterController::admin` |
| `chat-room/*` | `data`, `{id}`, `{id}/messages`, `send`, `admin-start`, `search-client` | `ChatRoom`, `ChatMessage` |
| `import*` | `GET /import`, `POST import-csv`, `GET/POST import/anggota-foto-json`, `GET .../hasil` (`import/photos` dan `import/sync-anggota-foto` sudah dihapus) | `ImportController` — **nonaktif** (`feature.import=false`, semua 404) |
| `api/jatim/*` | `getaccesstoken`, `signatureaccesstoken` | `JatimController` — butuh kredensial bank (nonaktif) |
| `maintenance/git-pull` | GET form + POST run | `SystemMaintenance` (`role:0`; POST + csrf) |

`updatingberita/{id}` dan `sendupdate/{id}/{tipe}` juga berada di backoffice
(`VaOwnerController`).

## Mobile / pihak ketiga (`/api`, tanpa `authGuard`)

| Method + Path | Handler | Auth |
| --- | --- | --- |
| `POST /api/loginapp`, `POST /api/loginapp/ganti-password-awal` | `Home` | — |
| `GET /api/listTransaksiApp/{id}`, `GET /api/listTagihanApp/{id}`, `GET /api/detailVaApp/{id}` | `SisparmaApp` | `authToken` + kepemilikan ID |
| `GET /api/transaksi/va/{va}/potensi-realisasi[/tahunan]` (`{va}` angka) | `PotensiRealisasiApi` | `authToken` + kepemilikan VA |
| `GET /api/detailAnggotaApp/{id}`, `detailTitparApp/{id}`, `targetSetoranApp/{id}`, `kekuranganTagihanApp/{id}`, `profilApp/{id}`, `anggotaAktifApp` | `SisparmaApp` | `authToken` + kepemilikan ID |
| `GET /api/kta/perpanjangan/{id}`, `GET .../{id}/members`, `GET .../{id}/status`, `POST /api/kta/perpanjangan/{id}` | `SisparmaApp` | `authToken` + kepemilikan ID |
| `GET/POST /api/profilApp/{id}/perubahan` | `SisparmaApp` | `authToken` + kepemilikan ID |
| `GET /api/ktaAnggotaApp/{id}`, `GET /api/ktaProfilApp/{id}` | `Titpar` | `authToken` (+ keanggotaan titpar untuk `ktaAnggotaApp`) |
| `POST /api/pendaftaran-anggota`, `/cek-nik`, `/status`, `/perbaikan`, `/perbaikan/data` | `PengajuanPendaftaran` | — |
| `POST /api/upload/{jenis}` (`foto_ktp`, `kesanggupan`, `keberatan`, `denah`, `kk`, `berita_acara`, `penunjukan`, `anggota_foto`) | `KtaUploadController::upload` | sesi admin role 0–3 atau sesi pendaftaran pemilik NIK |
| `GET /api/wilayah/*` | `Anggota` | — (data referensi) |
| `GET kendala/getvalist/{id}`, `getdata/{id}`, `history/{va}`, `POST kendala/upload` | `SisparmaApp` | `authToken` + kepemilikan ID/VA |
| `GET /api/app/version`, `GET /api/legal-documents` | `AppVersion`, `LegalDocuments` | — |
| `POST /api/device-token`, `POST /api/chat/start`, `GET /api/chat/unread[/{id}]`, `GET /api/chat/{id}/messages`, `POST /api/chat/send` | `api\DeviceToken`, `api\ChatMessage`, `ChatRoom` | `authToken` |
| `POST /api/v1.0/transfer-va/va-notify` | `Sisparma::va_notify` | signature bank — **nonaktif** selama `bankJatim.enabled=false` (503) |

## Konvensi respons

- Web: redirect + flashdata (`error`/sukses) atau view.
- Standar respons `/api/*` (keputusan ADR-008): setiap respons memakai field
  `status` boolean. Sukses: `{"status": true, ...}`, biasanya dengan `data`.
  Gagal: `{"status": false, "message": "..."}` dengan kode HTTP yang sesuai.
  - Respons yang berisi `status` selalu boolean. `status` berupa string
    (`"success"`/`"error"`) tidak lagi dipakai di `/api/*`.
  - Respons tanpa `status` tidak ada di `/api/*` lagi, kecuali endpoint
    bank (`transfer-va/va-notify`) yang memakai `responseCode`/`responseMessage`.
  - **Kode khusus login**: wajib ganti password mengembalikan `403` dengan
    `{"status":false,"code":"PASSWORD_CHANGE_REQUIRED"}`; login gagal `401`;
    dibatasi brute-force `429`; method selain POST `405`.
  - Catatan: `RoleFilter` (backoffice AJAX) masih mengembalikan
    `{"status":"error",...}` dan berada di luar standar `/api/*`.

Bentuk respons per endpoint (sudah diterapkan dan dikunci test):

| Endpoint | Handler | Bentuk sukses |
| --- | --- | --- |
| `POST /api/loginapp` | `Home::loginApp` | `status`, `message`, `user` |
| `POST /api/loginapp/ganti-password-awal` | `Home` | `status`, `message` |
| `GET /api/app/version` | `AppVersion::index` | `status`, `data` (`latest_version`, `latest_version_code`, `minimum_version_code`, `store_url`, `message`) — dibaca dari tabel `app_version` |
| `GET /api/legal-documents` | `LegalDocuments::apiIndex` | `status`, `data` |
| `GET /api/wilayah/*` | `Anggota::apiProvinsi`, `apiKabupaten`, `apiKecamatan`, `apiKelurahan` | `status`, `data` |
| `POST /api/pendaftaran-anggota` | `PengajuanPendaftaran::store` | `status`, `message`, `data` |
| `POST /api/pendaftaran-anggota/cek-nik` | `PengajuanPendaftaran::checkNik` | `status`, `available`, `message` |
| `POST /api/pendaftaran-anggota/status` | `PengajuanPendaftaran::status` | `status`, `data` |
| `POST /api/pendaftaran-anggota/perbaikan` dan `/perbaikan/data` | `PengajuanPendaftaran` | `status`, `message`/`data` |
| `POST /api/upload/{jenis}` | `KtaUploadController::upload` | sukses `status`, `message`, `file`, `url`; gagal `status:false`, `message`, `errors` |
| `POST /api/device-token` | `api\DeviceToken::register` | `status` |
| `POST /api/chat/*`, `GET /api/chat/*` | `ChatRoom`, `ChatMessage` | `status`, sesuai handler |
| `GET /api/ktaAnggotaApp/{id}`, `GET /api/ktaProfilApp/{id}` | `Titpar::ktaAnggotaApi`, `ktaProfilApi` | `status`, `data`, `person` |
| `/api/*` di `SisparmaApp` (`listTransaksiApp`, `profilApp`, `targetSetoranApp`, `kta/perpanjangan`, `kendala/*`, dll.) | `SisparmaApp` | `status` boolean (termasuk `targetSetoranApp`, `kendala/history`, `kendala/getdata`) |
| `GET /api/transaksi/va/{va}/potensi-realisasi*` | `PotensiRealisasiApi` | `status`, `data` |

Endpoint yang belum masuk tabel (mis. `POST /api/v1.0/transfer-va/va-notify`,
bank) belum diperiksa polanya dan tidak termasuk standar ini.

- Perubahan bentuk respons adalah perubahan kontrak. Wajib memperbarui
  dokumen ini dan `tests/feature/ApiContractTest.php`.
- `ApiContractTest` mengunci bentuk respons 12 endpoint di atas: `app/version`,
  `legal-documents`, `wilayah/*`, `pendaftaran-anggota/cek-nik`,
  `profilApp`, `listTransaksiApp`, `detailAnggotaApp`, `detailTitparApp`,
  `anggotaAktifApp`, `ktaProfilApp`, `ktaAnggotaApp`, dan
  `kta/perpanjangan/*/status`.

- Respons **error** `POST /api/upload/{jenis}` sudah memakai amplop ADR-008:
  `{"status": false, "message": "...", "errors": {"field": "pesan"}}`.
  Detail per field tetap tersedia di `errors` agar form Android bisa
  menampilkannya. Dikunci oleh `tests/feature/KtaUploadContractTest.php`.
- JSON error webhook bank: `{"responseCode":"...","responseMessage":"..."}`.
- Error role: `RoleFilter` mengembalikan `403` JSON
  (`{"status":"error","message":"Akses ditolak untuk role Anda."}`) untuk
  request AJAX/JSON, atau redirect ke `/` dengan flashdata untuk GET biasa;
  request tanpa sesi mendapat `401` JSON atau redirect ke `login`.
- Setiap perubahan kontrak `/api/*` wajib sinkron dengan aplikasi Android
  (lihat aturan di [00-project-map.md](00-project-map.md)).
