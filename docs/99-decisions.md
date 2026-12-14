# 99 — Keputusan Teknis (ADR ringan)

Catatan keputusan yang sudah final agar sesi berikutnya tidak mengulang
perdebatan atau "memperbaiki" hal yang memang disengaja. Format: konteks →
keputusan → konsekuensi.

## ADR-001 — Otorisasi role per-route, bukan inline

**Konteks:** cek role tersebar di controller dan tidak seragam.
**Keputusan:** `RoleFilter` dengan argumen `role:0,1,2,3`; matriks: baca
backoffice 0–4, tulis operasional 0–3, kelola user 0–2, maintenance 0.
**Konsekuensi:** route baru wajib memasang filter; cek inline yang tersisa
adalah lapisan kedua dan perlu dipindahkan bertahap.

## ADR-002 — Token API per anggota, tanpa token bersama

**Konteks:** ada token bersama hardcoded untuk client lama.
**Keputusan:** token `bin2hex(random_bytes(32))` disimpan di `api_tokens`,
dirotasi setiap login; filter memeriksa format lalu kecocokan DB; kepemilikan
ID/VA diperiksa di `AuthToken`.
**Konsekuensi:** client wajib login untuk mendapat token; token harus lolos
`^[A-Za-z0-9._~+/=-]{16,255}$`. Audit: `php spark security:api-tokens`.

## ADR-003 — Integrasi bank nonaktif secara default

**Konteks:** proyek belum terhubung ke bank; kode lama menerima webhook tanpa
verifikasi bila secret kosong.
**Keputusan:** `Config\BankJatim` dengan `enabled=false`; webhook menolak 503;
signature wajib saat aktif; kredensial hanya dari `.env`.
**Konsekuensi:** aktivasi harus lewat environment deploy, bukan `.env` lokal.
Jangan mengembalikan mode "skip signature".

## ADR-004 — Fitur import dinonaktifkan

**Konteks:** `ImportController` dulu mengarah ke server lama
`sisparma.malangkota.go.id` dan tidak dipakai. Per 2026-12-15 semua URL server
lama dihapus (termasuk route `import/photos`, `import/sync-anggota-foto`, dan
`Home::syncData`).
**Keputusan:** `feature.import=false`; controller mengembalikan 404; tombol
disembunyikan.
**Konsekuensi:** jangan hapus kode tanpa mengganti endpoint; aktifkan hanya
setelah URL sumber benar.

## ADR-005 — Baseline migrasi untuk database hasil dump

**Konteks:** dump server memuat skema tetapi `migrations` hanya sebagian,
sehingga `spark migrate` gagal `Duplicate column`.
**Keputusan:** `php spark migrate:baseline` mencatat versi yang sudah tercakup
tanpa mengeksekusi; migrasi data `000009`, `000013`, `000014` tidak dijalankan
ulang.
**Konsekuensi:** setiap restore dump baru wajib baseline; sertakan tabel
`migrations` saat membuat dump.

## ADR-006 — Identitas instansi Kota Bogor

**Konteks:** view/dokumen masih memakai branding Malang.
**Keputusan:** dokumen dan tampilan memakai Kota Bogor; lambang
`logobogor.png`, logo Dishub `dishub_bogor.png`; alamat Jl. Raya Tajur No. 54;
pejabat Kepala Dinas Dr. H. Sujatmiko Baliarto, ATD., M.M.
**Konsekuensi:** rujukan Perda dihapus sementara (placeholder `-`) sampai nomor
resmi tersedia; URL server lama sudah dihapus (lihat ADR-004).

## ADR-007 — Struktur dokumentasi dan verifikasi

**Konteks:** dokumen mudah basi dan AI sesi baru tidak konsisten.
**Keputusan:** `AGENTS.md` ringkas + protokol sesi; detail di
`11-ai-workflow.md`; status di `12-status.md`; keputusan di `99-decisions.md`;
`php spark docs:check` dijalankan lokal dan di CI.
**Konsekuensi:** setiap perubahan perilaku wajib memperbarui dokumen terkait.

## ADR-008 — Bentuk respons `/api/*` seragam (`status` boolean)

**Konteks:** respons `/api/*` memakai tiga pola (`"success"`/`"error"`,
boolean, dan tanpa `status`). Klien Android akan membutuhkan satu parser.
**Keputusan:** setiap respons `/api/*` berisi `status` boolean. Sukses:
`{"status": true, ...}` dengan `data` bila perlu. Gagal:
`{"status": false, "message": "..."}` dengan kode HTTP yang sesuai. Endpoint
`wilayah/*` memakai method API terpisah (`Anggota::apiProvinsi` dan kawan-
kawannya) agar dropdown backoffice tetap menerima array mentah. Diputuskan
oleh pemilik proyek pada 2026-12-14.
**Konsekuensi:**
- Respons `SisparmaApp` ikut berubah, termasuk handler kendala backoffice
  yang berada di controller yang sama. Web JS memeriksa `res.status` secara
  truthy, sehingga boolean lebih benar daripada string sebelumnya.
- `RoleFilter` untuk AJAX backoffice masih `"status":"error"` dan belum ikut
  diubah (di luar `/api/*`).
- Setiap perubahan bentuk di masa depan wajib memperbarui `06-api.md` dan
  `ApiContractTest`.

## ADR-009 — Unggahan: ekstensi dari MIME dan tolak eksekusi

**Konteks:** berkas disimpan di `public/uploads/` dengan nama dari
`getRandomName()`, yang memakai ekstensi kiriman klien. Berkas gambar yang
dinamai `*.php` akan tersimpan sebagai `.php` dan dapat dieksekusi Apache.
**Keputusan:** ekstensi selalu diambil dari MIME hasil deteksi isi
(`UploadService::safeName()`); `public/uploads/.htaccess` menonaktifkan
eksekusi skrip. `.gitignore` mengecualikan `.htaccess` dari aturan abaikan.
**Konsekuensi:** jalur upload baru wajib memakai `UploadService::safeName()`,
bukan `getRandomName()`. Aturan `.htaccess` hanya berlaku di Apache; nginx
butuh konfigurasi setara di server (lihat `deploy/nginx-uploads.conf`).

## ADR-010 — Profil sendiri boleh diubah semua role

**Konteks:** role 4 (Pengawas) dapat membuka `user/edit/{id}` miliknya, tetapi
`user/update/{id}` sebelumnya dibatasi `role:0,1,2` sehingga submit ditolak.
**Keputusan:** `user/edit/{id}` dan `user/update/{id}` hanya dijaga `authGuard`;
hak atas user lain ditentukan `Home::canManageUser` (hanya role 0–2, target di
bawahnya). Setelah menyimpan profil sendiri, role > 2 dikembalikan ke halaman
editnya. Endpoint `admin/maintenance/hash-legacy-passwords` dan string
`jukirmalang` dihapus (2026-12-15).
**Konsekuensi:** semua role dapat mengganti nama/username/password sendiri,
tetapi tidak dapat menaikkan role atau menyentuh akun lain.
