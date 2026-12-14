# 10 — Saran Pengembangan Lanjutan

Usulan diurut prioritas: keamanan dulu, lalu kerapian kode, lalu DX.
Butir bertanda [Android] menyentuh kontrak dengan aplikasi di folder terpisah
— sinkronkan kedua sisi (lihat [00-project-map.md](00-project-map.md)).

> Status 2026-12-14: butir 1 (integrasi bank nonaktif), 2, 3, 4, 5, 8, 9, 12
> (sebagian), dan 16 (sebagian) sudah dikerjakan. Fitur import dinonaktifkan
> lewat `feature.import`. Butir yang tersisa ditandai di bawah.

## P0 — Keamanan dan integritas (segera)

1. ~~**Bank integration.**~~ **Selesai (nonaktif)**: kredensial dipindah ke
   `app/Config/BankJatim.php`; `enabled = false` menolak webhook 503. Sisa untuk
   aktivasi: isi `partnerId`, `webhookSecret`, `clientId/secret`, lalu uji
   signature dengan bank.
2. ~~**Amankan endpoint mobile tanpa token [Android].**~~ **Selesai**:
   `kendala/*` dan endpoint `/api/*` per-ID (transaksi, tagihan, profil, KTA,
   potensi-realisasi) memakai `authToken` + cek kepemilikan. Aplikasi Android
   nanti harus mengirim token per-user sejak login.
3. ~~**Pindahkan endpoint keputusan kendala ke `authGuard` + role admin.**~~
   **Selesai**: `kendala/approve|reject|updatePotongan`, `kendalaindex`,
   `kendaladata`, `kendalaadmin`, `kendalaadminsave` kini di dalam `authGuard`;
   endpoint keputusan memakai `role:0,1,2,3`.
4. ~~**Kunci upload publik.**~~ **Selesai sebagian (2026-12-14)**:
   `public/uploads/.htaccess` memblokir eksekusi skrip, dan semua jalur upload
   memakai `UploadService::safeName()` (ekstensi dari MIME, bukan dari klien).
   Sisa: memindahkan `uploads/` ke luar web root dan aturan setara untuk nginx.
5. ~~**Hapus token bersama hardcoded di `AuthToken`.**~~ **Selesai**: jalur
   `Q%IOr4V=...` dihapus; token wajib ada di tabel `api_tokens` dan formatnya
   divalidasi sebelum query.
6. **Batasi `maintenance/git-pull`.** Role 0 sudah dicek inline; tambahkan
   batas IP admin dan audit tiap eksekusi (route tetap sensitif — RCE via pull).
7. **Bersihkan repo.** Pastikan `sisparGO.zip` (bila muncul kembali),
   `public/uploads/*`, `writable/*` runtime, dan `.env` tidak masuk VCS; simpan
   uploads/backup di luar repo. `.env.example` sudah tersedia dan sinkron dengan
   key yang dibaca kode.
8. ~~**Perbaiki route rusak.**~~ **Selesai**: route `whatsapp` dan
   `preview/penunjukan` (controller tidak ada) sudah dihapus.
9. ~~**Amankan `admin/maintenance/hash-legacy-passwords`.**~~ **Selesai
   sebagian**: `POST` + CSRF + `role:0`; password awal `Anggota::store` kini
   acak. Sisa: hapus password hardcoded `jukirmalang` dari kode migrasi setelah
   semua akun legacy termigrasi.

## P1 — Refactor bertahap (fase berjalan)

10. **Petakan lalu hapus duplikasi controller** (`Anggota`, `Chat*`,
    `Titpar*`, `Sisparma*`, `Pengajuan*`, `Kta*`). Langkah: daftar route aktif
    per controller → tandai yang tak ter-route → hapus satu per satu dengan
    test hijau.
11. **Pindahkan logika bisnis ke service layer.** Pola sudah dirintis
    (`MemberService`, `UploadService`, `FcmPushService`, `ChatSendLimiter`,
    `RegistrationAccount`, `PendaftaranHistory`, `DbLock`) — lanjutkan untuk
    potensi/tagihan dan pembayaran, tiap pindahan ditemani test karakterisasi.
12. **Rapikan matriks role.** `RoleFilter` sudah dipasang: tulis operasional
    `role:0,1,2,3`, kelola user `role:0,1,2`, maintenance `role:0`; baca
    backoffice `authGuard`. Sisa: pindahkan cek inline yang tersisa (`Home`,
    `Potensi`, `SystemMaintenance`, `Anggota`) dan tambah test per route baca.
13. **Standarkan respons API [Android].** Satu envelope JSON + kode error
    konsisten untuk `/api/*` (contoh sudah ada di `PotensiRealisasiApi` dan
    webhook) agar client Android punya kontrak stabil.

## P2 — DX dan dokumentasi

14. **Rawat folder `docs/` ini sebagai living doc.** Tiap PR yang mengubah
    perilaku wajib menyentuh berkas docs terkait; ketidakcocokan =
    docs diperbarui, bukan diabaikan.
15. **Tambah OpenAPI untuk `/api/*` [Android]** (bisa digenerate dari route +
    test) agar aplikasi Android punya kontrak resmi.
16. **CI lanjutan.** Sudah berjalan di `.github/workflows/ci.yml`:
    `composer validate`, `php -l` untuk `app/**` dan `public/**`,
    `vendor/bin/phpunit` (137 test), cek key `.env.example`, dan `actionlint`.
    Sisa: jalankan `tests/manual/` pada environment terjadwal dan tambah cache
    Composer bila waktu CI mulai lama.
17. **Seed demo + dump skema baseline** agar onboarding lokal tidak
    bergantung pada dump produksi (`app/Database/Seeds/` saat ini kosong).
18. **Hapus salinan `sisparGO.zip` dari alur kerja** (bila ada); ganti dengan tag/release Git.
19. **Isi path folder Android di [00-project-map.md](00-project-map.md).**
    Berkas pointer AI `AGENTS.md` sudah ada di root dan menunjuk ke `docs/`;
    pertahankan agar tetap sinkron.
20. **Seragamkan bentuk respons `/api/*` [Android, kontrak] — SELESAI**
    (ADR-008). Semua respons `/api/*` kini memakai `status` boolean.
    Sisa: `RoleFilter` (AJAX backoffice) masih memakai `"status":"error"`;
    diubah terpisah bila diputuskan.
21. **Pemeriksa drift dokumen.** `php spark docs:check` hanya memeriksa berkas
    dan tautan, belum isi. Usulan: perintah yang membandingkan daftar route
    `Routes.php` dengan tabel di `06-api.md`. Ini membutuhkan kode baru di
    `app/Commands/` dan perlu disetujui dulu.
22. **Selaraskan respons error `POST /api/upload/{jenis}` [Android, kontrak].**
    Masih memakai amplop `ResponseTrait::fail()` (`status` = kode HTTP,
    `error`, `messages`), bukan `{status:false, message}` seperti ADR-008.
    Butuh persetujuan karena mengubah kontrak.
23. **Periksa `detailTitparApp`.** Kueri subquery memakai `titpar_status` pada
    tabel `dishub_titpargrup`; gagal di fixture SQLite. Cek apakah kolom itu
    ada di skema MySQL produksi sebelum menambah test pengunci.
