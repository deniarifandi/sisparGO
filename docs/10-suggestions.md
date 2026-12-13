# 10 — Saran Pengembangan Lanjutan

Usulan diurut prioritas: keamanan dulu, lalu kerapian kode, lalu DX.
Butir bertanda [Android] menyentuh kontrak dengan aplikasi di folder terpisah
— sinkronkan kedua sisi (lihat [00-project-map.md](00-project-map.md)).

## P0 — Keamanan dan integritas (segera)

1. **Wajibkan `bankJatim.webhookSecret` di produksi.** Mode skip bila kosong
   hanya untuk transisi; tambahkan alarm/log menonjol tiap request yang lolos
   tanpa verifikasi, lalu hapus jalur skip.
2. **Amankan endpoint mobile tanpa token [Android].** `kendala/*` dan
   `GET /api/*` per-ID saat ini terbuka. Terapkan `authToken` (seperti grup
   chat) + cek kepemilikan ID terhadap identitas login. Ini perubahan kontrak
   — update aplikasi Android bersamaan.
3. **Kunci upload publik.** Validasi MIME/ekstensi + batas ukuran terpusat di
   `UploadService`; simpan di luar web root (atau deny via server); acak nama
   berkas; nonaktifkan eksekusi PHP di folder upload.
4. **Batasi `maintenance/git-pull`.** Tambah `role:0`, batasi IP admin, dan
   catat audit tiap eksekusi.
5. **Bersihkan repo.** Keluarkan `sisparGO.zip`, `public/uploads/*`,
   `writable/*` runtime, dan salinan `.env` dari VCS (pakai `.gitignore` +
   `git rm --cached`); simpan uploads/backup di luar repo.

## P1 — Refactor bertahap (fase berjalan)

6. **Petakan lalu hapus duplikasi controller** (`Anggota`, `Chat*`,
   `Titpar*`, `Sisparma*`, `Pengajuan*`, `Kta*`). Langkah: daftar route aktif
   per controller → tandai yang tak ter-route → hapus satu per satu dengan
   test hijau.
7. **Pindahkan logika bisnis ke service layer.** Pola sudah dirintis
   (`MemberService`, `UploadService`, `FcmPushService`, `ChatSendLimiter`,
   `RegistrationAccount`, `PendaftaranHistory`) — lanjutkan untuk
   potensi/tagihan dan pembayaran, tiap pindahan ditemani test karakterisasi.
8. **Normalisasi role.** Dokumen lama 0–3 vs kode 0–4: tetapkan satu matriks,
   sebaris dengan `RoleFilter` + `tests/unit/RoleFilterTest.php`.
9. **Standarkan respons API [Android].** Satu envelope JSON + kode error
   konsisten untuk `/api/*` (contoh sudah ada di `PotensiRealisasiApi` dan
   webhook) agar client Android punya kontrak stabil.

## P2 — DX dan dokumentasi

10. **Rawat folder `docs/` ini sebagai living doc.** Tiap PR yang mengubah
    perilaku wajib menyentuh berkas docs terkait; ketidakcocokan =
    docs diperbarui, bukan diabaikan.
11. **Tambah OpenAPI untuk `/api/*` [Android]** (bisa digenerate dari route +
    test) agar aplikasi Android punya kontrak resmi.
12. **CI minimal**: `composer test` + PHP lint + cek `.env.example` tetap
    sinkron dengan key yang dibaca kode (`grep bankJatim`, `FCM_*`,
    `login.*`, `TURNSTILE_*`).
13. **Seed demo + dump skema baseline** agar onboarding lokal tidak
    bergantung pada dump produksi.
14. **Hapus `sisparGO.zip` dari alur kerja**; ganti dengan tag/release Git.
15. **Isi path folder Android di [00-project-map.md](00-project-map.md)**
    dan pertimbangkan berkas pointer AI di tiap repo (mis. `AGENTS.md` yang
    menunjuk ke `docs/`) agar AI otomatis menemukan dokumentasi ini.
