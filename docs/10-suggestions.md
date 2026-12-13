# 10 — Saran Pengembangan Lanjutan

Usulan diurut prioritas: keamanan dulu, lalu kerapian kode, lalu DX.
Butir bertanda [Android] menyentuh kontrak dengan aplikasi di folder terpisah
— sinkronkan kedua sisi (lihat [00-project-map.md](00-project-map.md)).

## P0 — Keamanan dan integritas (segera)

1. **Wajibkan `bankJatim.webhookSecret` di produksi.** Mode skip bila kosong
   hanya untuk transisi; tambahkan alarm/log menonjol tiap request yang lolos
   tanpa verifikasi, lalu hapus jalur skip.
2. **Amankan endpoint mobile tanpa token [Android].** `kendala/getvalist|getdata|history`,
   `kendala/upload`, dan `GET /api/*` per-ID saat ini terbuka. Terapkan
   `authToken` (seperti grup chat) + cek kepemilikan ID terhadap identitas
   login. Ini perubahan kontrak — update aplikasi Android bersamaan.
3. **Pindahkan endpoint keputusan kendala ke `authGuard` + role admin.**
   `kendala/approve|reject|updatePotongan`, `kendalaindex`, `kendaladata`,
   `kendalaadmin`, `kendalaadminsave` saat ini berada di luar grup
   `authGuard` sehingga bisa dipanggil tanpa login.
4. **Kunci upload publik.** Validasi MIME/ekstensi + batas ukuran terpusat di
   `UploadService`; simpan di luar web root (atau deny via server); acak nama
   berkas; nonaktifkan eksekusi PHP di folder upload.
5. **Hapus token bersama hardcoded di `AuthToken`.** Jalur kompatibilitas
   `Q%IOr4V=...` menyetel `session.user_id` dari `client_id` kiriman client;
   hapus setelah semua aplikasi memakai token per-user di tabel `api_tokens`.
6. **Batasi `maintenance/git-pull`.** Role 0 sudah dicek inline; tambahkan
   batas IP admin dan audit tiap eksekusi (route tetap sensitif — RCE via pull).
7. **Bersihkan repo.** Keluarkan `sisparGO.zip` (bila ada), `public/uploads/*`,
   `writable/*` runtime, dan salinan `.env` dari VCS (pakai `.gitignore` +
   `git rm --cached`); simpan uploads/backup di luar repo. Tambahkan
   `.env.example` yang benar-benar sinkron dengan key yang dibaca kode.
8. **Perbaiki dua route rusak.** `Routes.php` menunjuk
   `PreviewController::penunjukan` dan `whatsapp::send`, padahal
   `app/Controllers/PreviewController.php` dan controller `Whatsapp` tidak ada.
9. **Amankan `admin/maintenance/hash-legacy-passwords`.** Ubah ke `POST` + CSRF,
   batasi ke role 0, dan hapus password hardcoded `jukirmalang` setelah migrasi
   selesai. Saat ini route ini bisa dijalankan Admin (role 3) lewat GET. Ganti
   juga password default `jukirmalang` di `Anggota::store` dengan password acak.

## P1 — Refactor bertahap (fase berjalan)

10. **Petakan lalu hapus duplikasi controller** (`Anggota`, `Chat*`,
   `Titpar*`, `Sisparma*`, `Pengajuan*`, `Kta*`). Langkah: daftar route aktif
   per controller → tandai yang tak ter-route → hapus satu per satu dengan
   test hijau.
11. **Pindahkan logika bisnis ke service layer.** Pola sudah dirintis
    (`MemberService`, `UploadService`, `FcmPushService`, `ChatSendLimiter`,
    `RegistrationAccount`, `PendaftaranHistory`) — lanjutkan untuk
    potensi/tagihan dan pembayaran, tiap pindahan ditemani test karakterisasi.
12. **Normalisasi role dan terapkan filter terpusat.** Saat ini belum ada
    `RoleFilter`; cek role tersebar inline di `Home`, `Potensi`,
    `SystemMaintenance`, `Anggota`, dan `Admin\*`. Tetapkan satu matriks,
    buat `RoleFilter`, lalu pasang `role:` di route (sebaris dengan test).
13. **Standarkan respons API [Android].** Satu envelope JSON + kode error
    konsisten untuk `/api/*` (contoh sudah ada di `PotensiRealisasiApi` dan
    webhook) agar client Android punya kontrak stabil.

## P2 — DX dan dokumentasi

14. **Rawat folder `docs/` ini sebagai living doc.** Tiap PR yang mengubah
    perilaku wajib menyentuh berkas docs terkait; ketidakcocokan =
    docs diperbarui, bukan diabaikan.
15. **Tambah OpenAPI untuk `/api/*` [Android]** (bisa digenerate dari route +
    test) agar aplikasi Android punya kontrak resmi.
16. **CI lanjutan.** Yang sudah berjalan di `.github/workflows/ci.yml`:
    `composer validate` + `php -l` untuk `app/**` dan `public/**`. Yang belum:
    `vendor/bin/phpunit` (menunggu `tests/` dipulihkan) dan cek key env yang
    dibaca kode (`grep bankJatim`, `FCM_*`, `login.*`, `TURNSTILE_*`).
17. **Seed demo + dump skema baseline** agar onboarding lokal tidak
    bergantung pada dump produksi (`app/Database/Seeds/` saat ini kosong).
18. **Hapus salinan `sisparGO.zip` dari alur kerja** (bila ada); ganti dengan tag/release Git.
19. **Isi path folder Android di [00-project-map.md](00-project-map.md).**
    Berkas pointer AI `AGENTS.md` sudah ada di root dan menunjuk ke `docs/`;
    pertahankan agar tetap sinkron.
