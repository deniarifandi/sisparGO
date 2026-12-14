# 05 — Alur End-to-End (Flows)

Diagram di bawah memakai sekuens ASCII. Aktor: `U` = user/browser,
`A` = aplikasi Android, `B` = Bank Jatim, `S` = server (folder ini).

## 5.1 Login web (session + remember-me)

Route: `GET /login` → `Home::login`; `POST /auth/login` (CSRF) →
`Home::loginPost`. Proteksi berikutnya: `AuthGuard::before`.

```text
U -> S : POST /auth/login {username, password, remember?}
S -> S : throttle? loginIsLocked(username) -> 5 gagal / 15 mnt
S -> DB: SELECT * FROM users WHERE username = ?
S -> S : password_verify(password, hash)?   // pesan generik bila gagal
S -> S : session.regenerate + set user_id/username/role/nama/isLoggedIn
S -> S : remember=1? insert auth_remember_tokens(selector, sha256(validator))
S <-- U: redirect / (+ cookie sisparma_remember selector:validator, 30 hari)

# Request berikutnya (AuthGuard):
U -> S : GET / + cookie
S -> S : session.isLoggedIn? ya -> lanjut
S -> S : tidak -> cocokkan cookie ^hex32:hex64^ ke DB, cek expiry + hash_equals
S -> S : valid -> set session + ROTASI validator (batasi replay)
S <-- U: redirect base_url('login') bila tetap tidak valid
```

## 5.2 Login aplikasi Android

Route: `POST /api/loginapp` → `Home::loginApp` (JSON). Tabel: `dishub_anggota`
dengan kunci `anggota_id`. Ganti password awal: `POST /api/loginapp/ganti-password-awal`.

```text
A -> S : POST /api/loginapp {username, password}   // hanya POST, else 405
S -> S : throttle? -> 429 "Too many attempts"
S -> DB: SELECT * FROM dishub_anggota WHERE anggota_id = ?
S <-- A: 401 bila user tidak ada / password salah
S -> DB: simpan/rotasi token per anggota di `api_tokens`
S <-- A: 200 + profil + token Bearer (wajib untuk endpoint per-ID berikutnya)
```

## 5.3 Pendaftaran publik → verifikasi → akun

Route: `/register/*` (+ filter CSRF; session `progress_nik`) + `admin/pendaftaran-anggota/*`.

```text
U -> S : GET /register/form : wizard (NIK + tanggal lahir -> progress_nik)
U -> S : POST /register/save : data diri + dokumen (KTP/KK/foto/denah/dsb.)
U -> S : POST /register/progress : cek status dengan NIK + tgl lahir
S -> DB: INSERT staging (register*, pengajuan_pendaftaran_anggota)

Admin -> S : GET admin/pendaftaran-anggota : antrean
Admin -> S : POST .../perbaikan/{id} : minta koreksi (+ history)
Admin -> S : POST .../approve/{id}   : setuju -> RegistrationAccount terbitkan akun
Admin -> S : POST .../reject/{id}    : tolak + alasan
A -> S : revisi via POST /api/pendaftaran-anggota/perbaikan (Android)
```

Perpanjangan KTA mengikuti pola sama: ajukan via
`POST /api/kta/perpanjangan/{id}` (`SisparmaApp::ajukanPerpanjanganKta`) lalu
`admin/kta-perpanjangan/approve|reject/{id}` (`KtaPerpanjanganController`).
Perubahan profil: `POST /api/profilApp/{id}/perubahan` lalu
`admin/anggota-perubahan/approve|reject/{id}`.

## 5.4 Potensi → tagihan → realisasi

Backoffice: grup `potensi/*` (`Potensi`); rekap API:
`GET /api/transaksi/va/{va}/potensi-realisasi[?tahun=]` (`{va}` angka) (`PotensiRealisasiApi`).

```text
Admin -> S : POST /potensi/store/{va} : tetapkan target
Admin -> S : POST /potensi/datatagihan    : daftar tagihan (DataTable)
A     -> S : GET /api/.../potensi-realisasi?tahun=YYYY
S -> DB     : DishubAnggotaModel::getVaWithTransaksi(va, tahun)
S <-- A     : {bulanan[], tahunan[]} dengan selisih = realisasi - potensi_setelah_kendala
```

## 5.5 Pembayaran VA via webhook Bank Jatim (belum aktif)

Proyek **belum terhubung ke bank**. Kredensial disiapkan di
`app/Config/BankJatim.php` (diisi lewat `.env`) untuk aktivasi nanti.

Route: `POST /api/v1.0/transfer-va/va-notify` → `Sisparma::va_notify`.
Selama `bankJatim.enabled = false`, semua request ditolak `503` (`5030000`)
sebelum payload diproses, sehingga tidak ada pembayaran palsu yang tersimpan.
Akses token/signature bank (`api/jatim/getaccesstoken`, `api/jatim/signatureaccesstoken`) juga memerlukan kredensial yang sama.

Saat integrasi diaktifkan (`bankJatim.enabled = true` + `webhookSecret` diisi):

```text
B -> S : POST /api/v1.0/transfer-va/va-notify {latestTransactionStatus,
         transactionStatusDesc, virtualAccountNo, amount, coreReferenceNo,
         transactionDate} + header X-SIGNATURE/X-TIMESTAMP/dsb.
S -> S : tulis audit log (header + body + IP) ke writable/logs/
S -> S : validasi struktur + format (VA 8-32 digit, coreRef <= 250,
         tanggal valid, amount >= 0, currency 3 huruf); gagal = 400 (4000002)
S -> S : verifyBankSignature: base64(HMAC-SHA512("POST:path:bearer:sha256(body):ts",
         webhookSecret)); secret kosong = 503 (5030001), signature salah = 401 (4010000)
S -> S : field dinormalisasi (tanggal -> Y-m-d H:i:s, amount -> string)
S -> DB: store_payment(status, desc, va, amount, coreRef, date)
S <-- B: 200 {"responseCode":"2000000", ...} / 400 {"responseCode":"4000002"}
```

## 5.6 Kendala lapangan (dispensasi/potongan)

Route: endpoint aplikasi (`kendala/getvalist|getdata|history/{id}`,
`kendala/upload`) wajib `authToken` per-user dan hanya mengembalikan data milik
anggota pemilik token. Endpoint backoffice (`kendalaindex`, `kendaladata`)
wajib login; keputusan (`kendalaadmin`, `kendalaadminsave`,
`kendala/approve|reject|updatePotongan`) wajib login + `role:0,1,2,3` (role 4
read-only). Lihat [07-security.md](07-security.md).

```text
A -> S : POST kendala/upload : laporan + bukti foto
A -> S : GET kendala/history/{id} : riwayat laporan
A -> S : GET kendala/getdata|getvalist/{id} : data pendukung
Admin -> S : GET kendalaindex / POST kendaladata : antrean (wajib login)
Admin -> S : GET kendalaadmin / POST kendalaadminsave : form admin (role 0-3)
Admin -> S : POST kendala/approve|reject|updatePotongan : putusan (role 0-3)
S -> DB     : potongan tersimpan -> mengurangi potensi (pengurangan_kendala)
```

## 5.7 Chat + push

Web: `chat-room/*` (`ChatRoom`, `ChatMessage`). Android (`authToken`):
`POST /api/device-token`, `POST /api/chat/start`, `GET /api/chat/.../messages`,
`POST /api/chat/send`. Layanan: `FcmPushService` (kirim), `device_push_tokens`
(simpan token), `ChatSendLimiter` (batasi spam).
