# Baseline Smoke Test (Step 1.4–1.6)

Checklist untuk mengunci perilaku sebelum refactor. Isi saat menjalankan di lokal/staging.
**Jangan jalankan di DB produksi.** Gunakan DB copy tersanitasi.

## Metadata

- Tanggal:
- Tester:
- Branch/commit: `refactor/baseline-docs` / (isi hash)
- Environment: lokal XAMPP / staging / lain
- PHP: 8.2.12 (baseline CLI)
- DB: MySQL/MariaDB (isi versi)
- Base URL:
- DB name:

## Status baseline otomatis (sudah dijalankan)

| Perintah | Hasil | Catatan |
|---|---|---|
| `php -v` | PASS | PHP 8.2.12 |
| `php spark env` | PASS | development |
| `php spark routes` | PASS | Snapshot: `work/baseline/routes.txt` |
| `php spark migrate:status` | PASS (command) | 2 applied, 12 pending (lihat bawah) |
| `composer test` | KNOWN ISSUE | PHPUnit 11.5.56: `No tests executed!` (exit code 1) + warning no coverage driver |

### Migrasi pending (perlu keputusan sebelum migrate)

Applied: `2026-09-16-000001 CreateAuthRememberTokens`, `2026-09-30-000002 CreatePotensiRiwayat`.

Pending:
- `2026-10-14-000003 AddJenisKendaraanToDishubTitpar`
- `2026-10-19-000004 AddSuratPenunjukanToDishubTitpar`
- `2026-10-19-000005 CreatePengajuanPendaftaranAnggota`
- `2026-10-19-000006 AddPendaftaranReviewAudit`
- `2026-10-19-000007 CreatePendaftaranHistory`
- `2026-10-19-000008 LinkApprovedRegistrationAccounts`
- `2026-10-19-000009 HashLegacyDefaultPasswords`
- `2026-10-20-000001 CreateLegalDocuments`
- `2026-10-22-000002 CreateDevicePushTokens`
- `2026-10-23-000001 AddDikelolaDishubRetritype`
- `2026-10-24-000001 AddAdminUtamaRole`
- `2026-10-27-000001 AdaptLegalDocumentsToSispargo`

**Keputusan:** [ ] jalankan di env ini / [ ] sudah jalan di env lain / [ ] tunda. Jangan jalankan tanpa konfirmasi data.

## Smoke test manual

Beri status: `PASS` / `FAIL` / `BLOCKED` / `N/A`. Simpan bukti (screenshot/log/response JSON tersanitasi).

### Hasil smoke HTTP read-only (2026-12-13, lokal)

| Cek | Hasil | Catatan |
|---|---|---|
| `GET /login` | PASS (200) | Halaman login tampil |
| `GET /register` | PASS (200) |  |
| `GET /publicdashboard` | PASS (200) |  |
| `GET /titpar/public` | PASS (200) | Perlu review exposure field |
| `GET /anggota/public` | PASS (200) | **Perlu review exposure PII** |
| `GET /kendalaindex` | FIXED (302 -> login) | Sebelumnya 200 publik; sekarang `authGuard` |
| `GET /kendalaadmin` | FIXED (302 -> login) | Sebelumnya 200 publik; sekarang `authGuard` |
| `GET /privacypolicy` | PASS (200) |  |
| `GET /legal-documents` | PASS (200) |  |
| `GET /api/app/version` | PASS (200) |  |
| `GET /api/legal-documents` | PASS (200) |  |
| `GET /api/wilayah/provinsi` | PASS (200) |  |
| `GET /` | PASS (302) | Redirect ke login (authGuard) |
| `GET /commandcenter` | PASS (302) | Redirect ke login (authGuard) |
| `GET /whatsapp` | FAIL (404) | Route ada; handler/respons perlu cek |
| `GET /api/transaksi/va/000/potensi-realisasi?tahun=20` | PASS (400) | Body respons kosong saat dicek via PowerShell |
| `POST /api/pendaftaran-anggota/cek-nik` (`nik=123`) | PASS (422) | Body respons kosong saat dicek via PowerShell |
| `POST /api/pendaftaran-anggota/cek-nik` (NIK 16 digit) | PASS (200) | JSON `available/message` |
| `POST /api/v1.0/transfer-va/va-notify` invalid structure | PASS (400) | Log: `SIGNATURE_CHECK=SKIPPED`, `Invalid payload structure` |
| `POST /api/v1.0/transfer-va/va-notify` invalid value (`bad-date`) | PASS (400) setelah patch lokal | Patch lokal menolak sebelum simpan; **belum di-commit**. Body respons 400 perlu verifikasi via curl/Postman |

> Catatan: smoke test ini read-only kecuali percobaan webhook. Percobaan webhook invalid-value sempat tercatat di log sebagai "Stored transaksi..." sebelum patch; pengecekan DB `.env` (`dishub2026`) menunjukkan `transaksi=0` dan `dump_transaksi=0` untuk `coreReferenceNo=BASELINE-INVALID-TEST`, tetapi anomali log-vs-DB tetap perlu konfirmasi.

### A. Auth & akses

- [ ] `GET /login` menampilkan form.
- [ ] Login valid -> redirect dashboard (`/`), session terisi.
- [ ] Login invalid -> pesan error, tidak ada session.
- [ ] Throttle login aktif setelah N percobaan (sesuai `login.maxAttempts`).
- [ ] `POST /logout` menghapus session.
- [ ] Akses route `authGuard` tanpa login -> redirect ke `base_url('login')`.
- [ ] Remember-me restore bekerja (jika diuji). Cookie `sisparma_remember` di-set/rotate.

Bukti:

### B. User/role (0-4)

- [ ] Superadmin (0) bisa buka user list/create/edit.
- [ ] Role non-superadmin tidak bisa akses reset login attempts.
- [ ] Pembatasan hierarki role saat create/edit user sesuai kode.
- [ ] Label role tampil benar: Superadmin/Supervisor/Admin Utama/Admin/Pengawas.

Bukti:

### C. Master data

- [ ] `/titpar` list/load DataTable.
- [ ] Create/edit titik parkir (termasuk koordinat/kecamatan/retribusi).
- [ ] Penugasan koordinator/anggota ke titik parkir.
- [ ] Update shift.
- [ ] `/anggota` list/create/edit.
- [ ] `/va-owner` list/create/edit; mapping VA-anggota-titpar.

Bukti:

### D. Potensi & realisasi

- [ ] `/potensi` list dan form potensi.
- [ ] Simpan/update potensi harian.
- [ ] Halaman realisasi/tagihan tampil.
- [ ] Export berjalan (jika fitur dipakai).
- [ ] API `GET /api/transaksi/va/{va}/potensi-realisasi?tahun=YYYY` (200).
- [ ] API tahunan `.../tahunan?tahun=YYYY` (200).
- [ ] Tahun invalid -> 400; VA tidak ada -> 404.

Bukti:

### E. Transaksi

- [ ] `/transaksi` list/load.
- [ ] Detail/invoice transaksi dapat dibuka.
- [ ] Data nominal/tanggal/VA tampil sesuai DB.

Bukti:

### F. Webhook Bank Jatim (CRITICAL)

Gunakan payload tersanitasi. Jangan pakai secret produksi di log publik.

- [ ] POST `/api/v1.0/transfer-va/va-notify` payload valid -> 200 `responseCode=2000000`, row masuk `transaksi`.
- [ ] POST duplikat (`coreReferenceNo` + tanggal sama) -> 200 sukses, row masuk `dump_transaksi` (bukan duplikat `transaksi`).
- [ ] Payload invalid (field wajib hilang) -> 400 `responseCode=4000002`.
- [ ] Signature invalid saat `bankJatim.webhookSecret` terisi -> 401 `responseCode=4010000`.
- [ ] Dengan secret kosong (mode transisi) -> request valid diproses (SKIPPED logged). Catat status ini.
- [ ] Log `[VA-NOTIFY]` muncul di `writable/logs/`.

Bukti:

### G. Kendala/dispensasi (CRITICAL ACCESS)

- [x] `/kendalaindex` tanpa login -> redirect ke `login` (302). Dengan login -> halaman tampil.
- [x] `/kendalaadmin` tanpa login -> redirect ke `login` (302).
- [x] `POST /kendaladata`, `/kendala/approve`, `/kendala/reject`, `/kendala/updatePotongan`, `/kendalaadminsave` tanpa login -> redirect `login` (303).
- [x] Role 4 (Pengawas) dengan sesi valid: `/kendalaindex` -> 200 (read-only), `/kendalaadmin` -> 302 ke `/`, `POST /kendala/approve` (XHR) -> 403 JSON "Akses ditolak untuk role Anda."
- [x] Role 0 (Superadmin) dengan sesi valid: `/kendalaadmin` -> 200.
- [x] Tombol approve/reject & select potongan disembunyikan untuk role 4 di view (`canManageKendala`).
- [ ] Submit/upload kendala (endpoint app: `/kendala/upload`) - masih publik, catat consumer.
- [ ] `POST /kendala/approve` (setelah login) mengubah status.
- [ ] `POST /kendala/reject` (setelah login) mengubah status.
- [ ] `POST /kendala/updatePotongan` (setelah login) mengubah nilai.
- [ ] Konfirmasi konsumen endpoint app (`getvalist`, `getdata`, `history`, `upload`) dan siapkan token/identitas jukir.

Bukti:
- Role 4 diuji via sesi remember-me sementara (user uji dibuat lalu dihapus; token dibersihkan). Hasil: GET `/kendalaindex` 200; GET `/kendalaadmin` 302 `.../public/`; POST `/kendala/approve` 403 `{"status":"error","message":"Akses ditolak untuk role Anda."}`.
- Tanpa login: GET 302, POST 303 ke `login` (lihat baris di atas).

### H. Pendaftaran publik / KTA

- [ ] `/register` landing + form tampil.
- [ ] Submit pendaftaran publik.
- [ ] Cek progress by NIK/kode.
- [ ] API `POST /api/pendaftaran-anggota/cek-nik` (NIK valid/invalid).
- [ ] API `POST /api/pendaftaran-anggota` (multipart + `request_id`) -> 201.
- [ ] Submit ulang `request_id` sama + payload sama -> idempotent (200/nomor sama).
- [ ] `request_id` sama + payload beda -> 409.
- [ ] `POST /api/pendaftaran-anggota/status` (throttle, format kode).
- [ ] Alur perbaikan (`perlu_perbaikan` -> kirim perbaikan).
- [ ] Admin approve/reject/request correction.
- [ ] File upload tersimpan privat di `writable/uploads/pendaftaran_anggota/`.

Bukti:

### I. Dashboard / publik

- [ ] `/` dashboard internal (login).
- [ ] `/commandcenter` (login).
- [ ] `/publicdashboard` (publik).
- [ ] `/titpar/public` JSON/response sesuai.
- [ ] `/anggota/public` response sesuai; catat field sensitif yang diekspos.
- [ ] Widget pendapatan/target/peta load tanpa error console fatal.

Bukti:

### J. API mobile/app

- [ ] `POST /api/loginapp` (kredensial valid/invalid).
- [ ] `POST /api/loginapp/ganti-password-awal`.
- [ ] `GET /api/listTransaksiApp/{id}`.
- [ ] `GET /api/listTagihanApp/{id}`.
- [ ] `GET /api/profilApp/{id}` / detail VA/titpar/anggota.
- [ ] `GET/POST /api/kta/perpanjangan/*`.
- [ ] `POST /api/device-token` dengan Bearer token valid.
- [ ] Chat endpoints dengan `authToken`.

Bukti:

## Fixture capture template (sanitasi wajib)

Simpan di tempat aman (jangan commit data real). Gunakan nilai dummy untuk NIK/HP/nama/alamat/token.

### Webhook VA - sukses
```json
{
  "request": {
    "method": "POST",
    "path": "/api/v1.0/transfer-va/va-notify",
    "headers": {"X-SIGNATURE":"<redacted>","X-TIMESTAMP":"<redacted>","X-PARTNER-ID":"<redacted>"},
    "body": {
      "latestTransactionStatus": "00",
      "transactionStatusDesc": "Success",
      "virtualAccountNo": "<VA>",
      "amount": "10000.00",
      "coreReferenceNo": "<UNIQUE_REF>",
      "transactionDate": "2026-01-01 00:00:00"
    }
  },
  "expected": {"http":200,"body":{"responseCode":"2000000","responseMessage":"Request has been processed successfully"},"db":"row inserted transaksi"}
}
```

### Webhook VA - duplikat
- same coreReferenceNo+date => 200 sukses, row masuk `dump_transaksi`.

### Webhook VA - invalid
- missing required field => 400 `4000002`.

### Potensi realisasi
```json
{"request":"GET /api/transaksi/va/{va}/potensi-realisasi?tahun=2026","expected":{"http":200,"status":"success","data.keys":["va","tahun","tahunan","bulanan"]}}
```

### Pendaftaran anggota
- cek-nik valid/terdaftar/tidak terdaftar.
- store multipart (field wajib + `request_id`).
- idempotent replay.
- status by nik+nomor_pengajuan.

## Known baseline issues

- [x] PHPUnit: `No tests executed!` — sudah ada suite karakterisasi; `composer test` lulus 61 test / 114 assertion (lihat [TESTING.md](TESTING.md)).
- [x] 12 migration pending di environment baseline — sudah di-baseline (backup + insert riwayat, lihat [DATABASE.md](DATABASE.md)).
- [x] Route kendala mutasi berada di luar `authGuard` — sudah dipindah ke `authGuard` + `role:0,1,2,3`.
- [ ] Webhook signature verification skip bila secret kosong.
- [ ] Endpoint `/anggota/public` perlu review exposure data.
- [ ] Ada duplikasi controller legacy (`Titpar*`, `Anggota*`, `*-Copy.php`).

## Signoff

- [ ] Semua alur kritikal punya status.
- [ ] Fixture kritikal tersimpan (sanitized).
- [ ] Issue baseline dipisah dari regresi refactor.
- [ ] Keputusan open questions yang memblokir dicatat di `docs/24_OPEN_QUESTIONS.md`.
