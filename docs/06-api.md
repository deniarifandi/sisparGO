# 06 — Katalog API dan Route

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
| `user/*` | `list`, `data`, `create`, `store`, `edit/{id}`, `update/{id}`, `userdelete/{id}`, `login-attempts`, `login-attempts/reset` (+csrf) | `Home` (cek role inline) |
| `va-owner/*` | CRUD + `data`, `getaccesstoken`, `get_titpar_anggota`, `other-titpar` | `VaOwnerController` |
| `transaksi/*` | CRUD + `data`, `invoice`, `send`, `va`, `gettransaksibulanan` | `Transaksi` |
| `potensi/*` | CRUD + `riwayat/*`, `datatagihan`, `realisasi`, `export*` | `Potensi` (ubah = role ≤ 2) |
| `tiket/*` | `pesan`, `store`, `histori`, `print` | `Tiket` |
| `anggota/*` | CRUD + `detail*`, `password` (+csrf), `wilayah/*` | `Anggota` (reset password = role < 4) |
| `titpar/*` | CRUD + `manage`, `assign-anggota`, `update-shift`, `surat-penunjukan`, `print-kta`, `add-koordinator`, `add-anggota`, `search-*`, `remove-*`, `change-coordinator`, `replace-koordinator`, `make-koordinator` | `Titpar` |
| `titpargrup/*` | CRUD | `Titpargrup` |
| `legal-documents` | `GET /legal-documents`, `POST save` (+csrf, `role:0,1,2,3`) | `LegalDocuments` |
| `kendala` (admin) | `GET kendalaindex`, `POST kendaladata`, `GET kendalaadmin` + `POST kendalaadminsave` (`role:0,1,2,3`), `POST kendala/approve\|reject\|updatePotongan` (`role:0,1,2,3`) | `SisparmaApp` |
| `admin/*` | `pendaftaran-anggota/*`, `register/*`, `titpar/*`, `anggota/*`, `anggota-perubahan/*`, `kta-perpanjangan/*`, `maintenance/hash-legacy-passwords` (POST +csrf, `role:0`) | `Admin\*` (7 controller) |
| KTA | `kta/data`, `kta/registeranggota`, `kta/approve`, `kta/reject`, `kta/penunjukan-upload` | `Admin\RegisterController`, `KtaController`, `KtaUploadController` |
| `perijinan` | `/perijinan` | `RegisterController::admin` |
| `chat-room/*` | `data`, `{id}`, `{id}/messages`, `send`, `new`, `admin-start`, `search-client` | `ChatRoom`, `ChatMessage` |
| `import*` | `GET /import`, `POST import-csv`, `GET import/photos`, `GET import/sync-anggota-foto`, `GET/POST import/anggota-foto-json`, `GET .../hasil` | `ImportController` — **nonaktif** (`feature.import=false`, semua 404) |
| `api/jatim/*` | `getaccesstoken`, `signatureaccesstoken`, `getsignature`, `create-va`, `inquiry-va` | `JatimController`, `Jatim` — butuh kredensial bank (nonaktif) |
| `maintenance/git-pull` | GET form + POST run (+ csrf) | `SystemMaintenance` (cek role 0) |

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
| `POST /api/upload/{jenis}`, `/api/upload/{kesanggupan,keberatan,denah,kk,berita_acara,penunjukan}` | `KtaUploadController` | — |
| `GET /api/wilayah/*` | `Anggota` | — (data referensi) |
| `GET kendala/getvalist/{id}`, `getdata/{id}`, `history/{va}`, `POST kendala/upload` | `SisparmaApp` | `authToken` + kepemilikan ID/VA |
| `GET /api/app/version`, `GET /api/legal-documents` | `AppVersion`, `LegalDocuments` | — |
| `POST /api/device-token`, `POST /api/chat/start`, `GET /api/chat/unread[/{id}]`, `GET /api/chat/{id}/messages`, `POST /api/chat/send` | `api\DeviceToken`, `api\ChatMessage`, `ChatRoom` | `authToken` |
| `POST /api/v1.0/transfer-va/va-notify` | `Sisparma::va_notify` | signature bank — **nonaktif** selama `bankJatim.enabled=false` (503) |

## Konvensi respons

- Web: redirect + flashdata (`error`/sukses) atau view.
- Bentuk JSON `/api/*` tidak seragam. Klien Android harus menangani pola-pola
  berikut (diverifikasi dari kode):
  - **Pola A — string** (`SisparmaApp`, `PotensiRealisasiApi`, `AppVersion`):
    sukses `{"status":"success", ...}`, gagal `{"status":"error","message":"..."}`.
  - **Pola B — boolean** (`loginapp`, `ChatRoom`, `ChatMessage`): sukses
    `{"status":true, ...}`, gagal `{"status":false,"message":"..."}`.
  - **Pola C — tanpa `status`**: hanya `message` (dan/atau `data`); klien
    membedakan lewat kode HTTP. Dipakai `ganti-password-awal`, seluruh
    dan `pendaftaran-anggota/*` (lihat tabel).
  - **Pola D — array/objek mentah**: tanpa pembungkus; `wilayah/*` mengembalikan
    array baris langsung.
  - **Kode khusus login**: wajib ganti password mengembalikan `403` dengan
    `{"status":false,"code":"PASSWORD_CHANGE_REQUIRED"}`; login gagal `401`;
    dibatasi brute-force `429`; method selain POST `405`.

Pemetaan per endpoint (diverifikasi dari kode):

| Endpoint | Handler | Pola |
| --- | --- | --- |
| `POST /api/loginapp` | `Home::loginApp` | B |
| `POST /api/loginapp/ganti-password-awal` | `Home` | C (`message`) |
| `GET /api/app/version` | `AppVersion::index` | A |
| `GET /api/legal-documents` | `LegalDocuments::apiIndex` | C (`data` saja) |
| `GET /api/wilayah/*` | `Anggota` | D |
| `POST /api/pendaftaran-anggota` | `PengajuanPendaftaran::store` | C (`message`, `data`) |
| `POST /api/pendaftaran-anggota/cek-nik` | `PengajuanPendaftaran::checkNik` | C (`available`, `message`) |
| `POST /api/pendaftaran-anggota/status` | `PengajuanPendaftaran::status` | C (`data`) |
| `POST /api/pendaftaran-anggota/perbaikan` dan `/perbaikan/data` | `PengajuanPendaftaran` | C (`message`, `data`) |
| `POST /api/upload/{jenis}` | `KtaUploadController::upload` | B (sukses); gagal mengikuti helper `fail()` CI4, belum diverifikasi bentuknya |
| `POST /api/device-token` | `api\DeviceToken::register` | B |
| `POST /api/chat/*`, `GET /api/chat/*` | `ChatRoom`, `ChatMessage` | B |
| `GET /api/ktaAnggotaApp/{id}`, `GET /api/ktaProfilApp/{id}` | `Titpar::ktaAnggotaApi`, `ktaProfilApi` | A (`status`, `data`, `person`) |
| `GET/POST /api/kta/perpanjangan/*`, `GET/POST profilApp/*`, dan endpoint `SisparmaApp` lainnya | `SisparmaApp` | A pada sebagian besar handler yang sudah dibaca (sukses `success`, gagal `error`); handler lain belum diverifikasi satu per satu |
| `GET /api/transaksi/va/{va}/potensi-realisasi*` | `PotensiRealisasiApi` | A |

Endpoint yang belum masuk tabel di atas (mis. `POST /api/v1.0/transfer-va/va-notify`)
belum diperiksa polanya; jangan mengasumsikan dari daftar ini.
- Penyeragaman bentuk respons adalah perubahan kontrak dan membutuhkan
  persetujuan, lihat [10-suggestions.md](10-suggestions.md).
- Bentuk respons 8 endpoint di tabel di atas dikunci oleh
  `tests/feature/ApiContractTest.php`. Mengubah bentuk salah satunya harus
  disertai pembaruan dokumen ini dan test tersebut.
- JSON error webhook bank: `{"responseCode":"...","responseMessage":"..."}`.
- Error role: `RoleFilter` mengembalikan `403` JSON
  (`{"status":"error","message":"Akses ditolak untuk role Anda."}`) untuk
  request AJAX/JSON, atau redirect ke `/` dengan flashdata untuk GET biasa;
  request tanpa sesi mendapat `401` JSON atau redirect ke `login`.
- Setiap perubahan kontrak `/api/*` wajib sinkron dengan aplikasi Android
  (lihat aturan di [00-project-map.md](00-project-map.md)).
