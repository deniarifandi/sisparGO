# 10 — Saran Pengembangan Lanjutan

Usulan diurut prioritas: keamanan dulu, lalu kerapian kode, lalu DX.
Butir bertanda [Android] menyentuh kontrak dengan aplikasi di folder terpisah
— sinkronkan kedua sisi (lihat [00-project-map.md](00-project-map.md)).

> Status 2026-12-14: butir 3, 8 (sebagian), 9, 12 (sebagian), dan 16 (sebagian)
> sudah dikerjakan. Butir yang tersisa ditandai di bawah.

## P0 — Keamanan dan integritas (segera)

1. **Wajibkan `bankJatim.webhookSecret` di produksi.** Mode skip bila kosong
   hanya untuk transisi; tambahkan alarm/log menonjol tiap request yang lolos
   tanpa verifikasi, lalu hapus jalur skip.
2. **Amankan endpoint mobile tanpa token [Android].** `kendala/getvalist|getdata|history`,
   `kendala/upload`, dan `GET /api/*` per-ID saat ini terbuka. Terapkan
   `authToken` (seperti grup chat) + cek kepemilikan ID terhadap identitas
   login. Ini perubahan kontrak — update aplikasi Android bersamaan.
3. ~~**Pindahkan endpoint keputusan kendala ke `authGuard` + role admin.**~~
   **Selesai**: `kendala/approve|reject|updatePotongan`, `kendalaindex`,
   `kendaladata`, `kendalaadmin`, `kendalaadminsave` kini di dalam `authGuard`;
   endpoint keputusan memakai `role:0,1,2,3`.
4. **Kunci upload publik.** Validasi MIME/ekstensi + batas ukuran terpusat di
   `UploadService`; simpan di luar web root (atau deny via server); acak nama
   berkas; nonaktifkan eksekusi PHP di folder upload.
5. **Hapus token bersama hardcoded di `AuthToken`.** Jalur kompatibilitas
   `Q%IOr4V=...` menyetel `session.user_id` dari `client_id` kiriman client;
   hapus setelah semua aplikasi memakai token per-user di tabel `api_tokens`.
6. **Batasi `maintenance/git-pull`.** Role 0 sudah dicek inline; tambahkan
   batas IP admin dan audit tiap eksekusi (route tetap sensitif — RCE via pull).
7. **Bersihkan repo.** Pastikan `sisparGO.zip` (bila muncul kembali),
   `public/uploads/*`, `writable/*` runtime, dan `.env` tidak masuk VCS; simpan
   uploads/backup di luar repo. `.env.example` sudah tersedia dan sinkron dengan
   key yang dibaca kode.
8. **Perbaiki route rusak yang tersisa.** Route `whatsapp` sudah dihapus, tetapi
   `preview/penunjukan/{any}` masih menunjuk `PreviewController::penunjukan`
   padahal `app/Controllers/PreviewController.php` tidak ada.
9. ~~**Amankan `admin/maintenance/hash-legacy-passwords`.**~~ **Selesai
   sebagian**: sudah `POST` + CSRF + `role:0`. Sisa: hapus password hardcoded
   `jukirmalang` dan ganti password awal `Anggota::store` dengan nilai acak.

## P1 — Refactor bertahap (fase berjalan)

10. **Petakan lalu hapus duplikasi controller** (`Anggota`, `Chat*`,
    `Titpar*`, `Sisparma*`, `Pengajuan*`, `Kta*`). Langkah: daftar route aktif
    per controller → tandai yang tak ter-route → hapus satu per satu dengan
    test hijau.
11. **Pindahkan logika bisnis ke service layer.** Pola sudah dirintis
    (`MemberService`, `UploadService`, `FcmPushService`, `ChatSendLimiter`,
    `RegistrationAccount`, `PendaftaranHistory`, `DbLock`) — lanjutkan untuk
    potensi/tagihan dan pembayaran, tiap pindahan ditemani test karakterisasi.
12. **Perluas matriks role.** `RoleFilter` sudah ada dan dipakai di route
    sensitif (legal documents, impor foto, kendala admin, hash legacy). Sisa:
    tetapkan matriks untuk seluruh route backoffice, pasang `role:`, dan
    pindahkan cek inline yang tersisa (`Home`, `Potensi`, `SystemMaintenance`,
    `Anggota`) agar seragam.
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
    `composer validate`, `php -l` untuk `app/**` dan `public/**`, serta
    `vendor/bin/phpunit` (87 test). Sisa: cek key env yang dibaca kode
    (`grep bankJatim`, `FCM_*`, `login.*`, `TURNSTILE_*`) dan jalankan
    `tests/manual/` pada environment terjadiwal.
17. **Seed demo + dump skema baseline** agar onboarding lokal tidak
    bergantung pada dump produksi (`app/Database/Seeds/` saat ini kosong).
18. **Hapus salinan `sisparGO.zip` dari alur kerja** (bila ada); ganti dengan tag/release Git.
19. **Isi path folder Android di [00-project-map.md](00-project-map.md).**
    Berkas pointer AI `AGENTS.md` sudah ada di root dan menunjuk ke `docs/`;
    pertahankan agar tetap sinkron.
