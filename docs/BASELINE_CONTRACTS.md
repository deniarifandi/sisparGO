# Baseline Kontrak Endpoint Kritis (Step 1.3)

Snapshot baseline untuk refactor. Sumber: `app/Config/Routes.php`, controller terkait, dan `work/baseline/routes.txt` (hasil `php spark routes`).
Status: **CONFIRMED dari kode** kecuali disebut ASSUMPTION/NEEDS CLARIFICATION.

## Ringkasan risiko

| Area | Auth aktual | Risiko | Aturan refactor |
|---|---|---|---|
| Webhook Bank Jatim VA | Publik (tanpa session, tanpa `authToken`) | High: endpoint finansial publik; signature masih mode transisi | Jangan ubah path/payload/response tanpa koordinasi bank; hardening bertahap |
| API mobile/app | Campuran: publik, `authToken`, dan beberapa endpoint pakai ID di path tanpa filter route | High: backward compatibility mobile | Freeze contract; tambah versi/adapter jika berubah |
| Pendaftaran anggota publik | Publik + throttling | High: data pribadi/berkas | Jangan expose data privat; pertahankan validasi/idempotency `request_id` |
| Kendala/dispensasi | **Campuran, sebagian di luar `authGuard`** | Critical akses | Audit dulu mana yang memang publik sebelum memindah; jangan ubah perilaku diam-diam |
| Endpoint publik data | Publik (`/anggota/public`, `/titpar/public`) | Medium: potensi data exposure | Review field yang diekspos sebelum refactor |

## 1) Webhook Bank Jatim (CRITICAL)

| Method | Path | Controller | Auth/filter | Kontrak |
|---|---|---|---|---|
| POST | `/api/v1.0/transfer-va/va-notify` | `App\Controllers\Sisparma::va_notify` | None di route | Webhook notifikasi pembayaran VA |

**Request (CONFIRMED):**
- Content-Type: JSON.
- Body minimal: `latestTransactionStatus`, `transactionStatusDesc`, `virtualAccountNo`, `amount`, `coreReferenceNo`, `transactionDate`.
- Header yang dibaca/log: `X-SIGNATURE`, `X-TIMESTAMP`, `X-PARTNER-ID`, `X-CLIENT-KEY`, `CHANNEL-ID`, `X-EXTERNAL-ID`, `Content-Type`.

**Perilaku (CONFIRMED):**
- Selalu log audit request ke log CI4 (`[VA-NOTIFY] ...`) termasuk header/body mentah (catatan: perlu review PII/secret logging saat hardening).
- Signature check (`verifyBankSignature`) memakai `bankJatim.webhookSecret`.
  - Secret kosong => `SIGNATURE_CHECK=SKIPPED` (mode transisi, request tetap diproses).
  - Secret terisi + signature invalid/missing => HTTP 401 JSON `{"responseCode":"4010000","responseMessage":"Unauthorized..."}`.
- Payload invalid => HTTP 400 JSON `{"responseCode":"4000002","responseMessage":"Invalid JSON structure"}`.
- Duplikat (`coreReferenceNo` + tanggal transaksi sama di `transaksi`) => insert ke `dump_transaksi`, return sukses.
- Baru => insert ke `transaksi`.
- Sukses => HTTP 200 JSON `{"responseCode":"2000000","responseMessage":"Request has been processed successfully"}`.

**Kompatibilitas refactor:**
- JANGAN ubah path, method, shape response sukses/error yang mungkin diharapkan bank.
- Ubah logging agar tidak menyimpan data sensitif berlebihan.
- Aktifkan signature enforcement hanya setelah ada sample request production valid.

## 2) API Mobile/App (HIGH)

### Auth & device/chat

| Method | Path | Controller | Auth/filter | Catatan |
|---|---|---|---|---|
| POST | `/api/loginapp` | `Home::loginApp` | None | Login app; jangan ubah payload/response tanpa compat |
| POST | `/api/loginapp/ganti-password-awal` | `Home::changeInitialPassword` | None | Password awal/forced change flow |
| POST | `/api/device-token` | `api\DeviceToken::register` | `authToken` | Bearer token |
| POST | `/api/chat/start` | `ChatRoom::start` | `authToken` |  |
| GET | `/api/chat/unread` | `api\ChatMessage::unread` | `authToken` |  |
| GET | `/api/chat/unread/{id}` | `api\ChatMessage::unread/$1` | `authToken` |  |
| GET | `/api/chat/{id}/messages` | `api\ChatMessage::messages/$1` | `authToken` |  |
| POST | `/api/chat/send` | `api\ChatMessage::send` | `authToken` |  |

**authToken (CONFIRMED):** menerima `Authorization: Bearer <token>`. Ada kompatibilitas token shared legacy hardcoded; token juga bisa cocok dengan tabel `api_tokens`. Perubahan filter ini berisiko memutus app lama.

### Data app (umumnya publik-by-route, ID-based)

| Method | Path | Controller | Auth/filter | Catatan |
|---|---|---|---|---|
| GET | `/api/listTransaksiApp/{anggota_id}` | `SisparmaApp::listTransaksiApp` | None | Kontrak mobile lama |
| GET | `/api/listTagihanApp/{anggota_id}` | `SisparmaApp::listTagihanApp` | None |  |
| GET | `/api/detailVaApp/{anggota_id}` | `SisparmaApp::detailVaApp` | None |  |
| GET | `/api/detailAnggotaApp/{anggota_id}` | `SisparmaApp::detailAnggotaApp` | None |  |
| GET | `/api/detailTitparApp/{anggota_id}` | `SisparmaApp::detailTitparApp` | None |  |
| GET | `/api/targetSetoranApp/{anggota_id}` | `SisparmaApp::targetSetoranApp` | None |  |
| GET | `/api/kekuranganTagihanApp/{anggota_id}` | `SisparmaApp::kekuranganTagihanApp` | None |  |
| GET | `/api/profilApp/{anggota_id}` | `SisparmaApp::profilApp` | None |  |
| GET | `/api/kta/perpanjangan/{anggota_id}` | `SisparmaApp::listPerpanjanganKta` | None |  |
| GET | `/api/kta/perpanjangan/{anggota_id}/members` | `SisparmaApp::anggotaPerpanjanganKta` | None |  |
| POST | `/api/kta/perpanjangan/{anggota_id}` | `SisparmaApp::ajukanPerpanjanganKta` | None |  |
| GET | `/api/kta/perpanjangan/{anggota_id}/status` | `SisparmaApp::statusPerpanjanganKta` | None |  |
| POST | `/api/profilApp/{anggota_id}/perubahan` | `SisparmaApp::ajukanPerubahanProfil` | None |  |
| GET | `/api/profilApp/{anggota_id}/perubahan` | `SisparmaApp::statusPerubahanProfil` | None |  |
| GET | `/api/ktaAnggotaApp/{anggota_id}` | `Titpar::ktaAnggotaApi` | None |  |
| GET | `/api/ktaProfilApp/{anggota_id}` | `Titpar::ktaProfilApi` | None |  |
| GET | `/api/anggotaAktifApp` | `SisparmaApp::anggotaAktifApp` | None | Review exposure data |

**NEEDS CLARIFICATION:** apakah app lama masih mengandalkan endpoint ID-based tanpa token/session? Jangan tambah auth baru tanpa adapter.

## 3) Potensi/Realisasi API (HIGH, dipakai klien)

| Method | Path | Controller | Auth/filter | Kontrak |
|---|---|---|---|---|
| GET | `/api/transaksi/va/{va}/potensi-realisasi?tahun=YYYY` | `PotensiRealisasiApi::bulanan` | None | JSON `{status,data{va,tahun,bulanan[],tahunan[]}}` |
| GET | `/api/transaksi/va/{va}/potensi-realisasi/tahunan?tahun=YYYY` | `PotensiRealisasiApi::tahunan` | None | JSON `{status,data{va,tahun,tahunan[]}}` |

**Validasi (CONFIRMED):** `tahun` 4 digit 1900-9999 (default tahun berjalan). VA tidak ditemukan => 404 JSON error. Tahun invalid => 400 JSON error.
**Kompatibilitas:** pertahankan shape response/field (`status`, `data.bulanan`, `data.tahunan`, field numerik).

## 4) Pendaftaran Anggota Publik (HIGH, PII)

| Method | Path | Controller | Auth/filter | Kontrak |
|---|---|---|---|---|
| POST | `/api/pendaftaran-anggota/cek-nik` | `PengajuanPendaftaran::checkNik` | None | Cek NIK 16 digit; JSON `{available,message}` |
| POST | `/api/pendaftaran-anggota` | `PengajuanPendaftaran::store` | None | Submit multipart; butuh `request_id` (idempotency) |
| POST | `/api/pendaftaran-anggota/status` | `PengajuanPendaftaran::status` | None | Cek status by NIK+nomor_pengajuan; throttled |
| POST | `/api/pendaftaran-anggota/perbaikan/data` | `PengajuanPendaftaran::revisionData` | None | Ambil data perbaikan by NIK+nomor_pengajuan; throttled |
| POST | `/api/pendaftaran-anggota/perbaikan` | `PengajuanPendaftaran::revise` | None | Submit perbaikan multipart |

**Aturan penting (CONFIRMED):**
- NIK harus 16 digit. `request_id` dipakai untuk idempotency/replay-safe submit.
- Status response hanya mengekspos alasan bila status `ditolak/perlu_perbaikan`; catatan internal approval tidak diekspos.
- Dokumen privat disimpan di `writable/uploads/pendaftaran_anggota/` (jangan diekspos publik).
- Lihat detail payload/response: [pendaftaran-anggota-api.md](pendaftaran-anggota-api.md).

## 5) Kendala/Dispensasi (CRITICAL ACCESS REVIEW)

| Method | Path | Controller | Auth/filter | Catatan |
|---|---|---|---|---|
| GET | `/kendalaindex` | `SisparmaApp::kendalaindex` | `authGuard` | Halaman/list kendala (backoffice) |
| POST | `/kendaladata` | `SisparmaApp::kendaladata` | `authGuard` | Data/filter (backoffice) |
| GET | `/kendalaadmin` | `SisparmaApp::kendalaAdminForm` | `authGuard` + `role:0,1,2,3` | Form admin |
| POST | `/kendalaadminsave` | `SisparmaApp::kendalaAdminSave` | `authGuard` + `role:0,1,2,3` | Simpan admin |
| POST | `/kendala/approve` | `SisparmaApp::approve` | `authGuard` + `role:0,1,2,3` | Mutasi status approval |
| POST | `/kendala/reject` | `SisparmaApp::reject` | `authGuard` + `role:0,1,2,3` | Mutasi status approval |
| POST | `/kendala/updatePotongan` | `SisparmaApp::updatePotongan` | `authGuard` + `role:0,1,2,3` | Mutasi nilai potongan |
| GET | `/kendala/getvalist/{user_id}` | `SisparmaApp::getvalist` | **None (app, TODO token)** | Dipakai app jukir |
| POST | `/kendala/upload` | `SisparmaApp::upload` | **None (app, TODO token)** | Upload bukti dari app |
| GET | `/kendala/getdata/{id}` | `SisparmaApp::getdata` | **None (app, TODO token)** |  |
| GET | `/kendala/history/{va}` | `SisparmaApp::history` | **None (app, TODO token)** |  |

**DIUBAH 2026-12-13:** endpoint backoffice/admin (`kendalaindex`, `kendaladata`, `kendalaadmin`, `kendalaadminsave`, `approve`, `reject`, `updatePotongan`) dipindah ke grup `authGuard` di `Routes.php`. Smoke check: tanpa login -> redirect `login` (302 GET / 303 POST).
**DIUBAH 2026-12-13 (role):** mutasi/kelola kendala memakai filter baru `role:0,1,2,3` (`app/Filters/RoleFilter.php`). Role 4 (Pengawas) tetap bisa membuka daftar (`/kendalaindex`) tetapi ditolak di `kendalaadmin`/`kendalaadminsave`/`approve`/`reject`/`updatePotongan` (GET -> redirect, XHR/POST -> 403 JSON). Tombol aksi & select potongan disembunyikan untuk role 4 di view.
**NEEDS CLARIFICATION:** endpoint app jukir (`getvalist`, `upload`, `getdata`, `history`) masih publik dan belum memakai token. Siapkan token/identitas jukir saat setup aplikasi selesai.

## 6) Endpoint Publik Lain yang Perlu Dicek Exposure

| Method | Path | Controller | Catatan |
|---|---|---|---|
| GET | `/publicdashboard` | `Home::publicdashboard` | Publik by design |
| GET | `/titpar/public` | `Home::titparPublic` | Publik; cek field sensitif |
| GET | `/anggota/public` | `Home::anggotaPublic` | **Review PII exposure** |
| GET | `/api/wilayah/*` | `Anggota::provinsi/kabupaten/kecamatan/kelurahan` | Referensi wilayah publik |
| GET | `/whatsapp` | `whatsapp::send` | Test/debug endpoint? review |

## 7) Artefak Baseline

- `work/baseline/routes.txt` — output `php spark routes` (lokal, tidak di-commit).
- `work/baseline/migrate_status.txt` — output `php spark migrate:status`.
- `docs/_baseline_routes.txt` / `docs/_baseline_migrate_status.txt` — jika ada, jangan commit sebagai artefak sementara.

## 8) Checklist verifikasi kontrak (lanjutan)

- [ ] Simpan 1 sample payload webhook VA sukses + duplikat (disanitasi).
- [ ] Simpan 1 sample response sukses/404/400 untuk potensi-realisasi.
- [ ] Simpan sample request/response login app + 1 endpoint data app.
- [ ] Konfirmasi konsumen `/kendala/*` (web admin, app jukir, atau publik).
- [ ] Konfirmasi apakah `/anggota/public` masih dipakai.
- [ ] Setelah konfirmasi, tetapkan test karakterisasi untuk webhook, potensi, pendaftaran.
