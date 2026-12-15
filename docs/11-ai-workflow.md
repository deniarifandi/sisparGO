# 11 — Alur Kerja AI dan Definition of Done

Dokumen ini mengikat setiap sesi AI yang mengerjakan repo ini: urutan kerja,
tingkat risiko, format rencana, verifikasi, dan kewajiban memperbarui
dokumentasi. `AGENTS.md` di root memuat versi ringkasnya; bila keduanya
berbeda, versi di sini yang berlaku.

## Prinsip

1. **Kode adalah sumber kebenaran.** Dokumen yang tidak cocok dengan kode harus
   diperbarui, bukan diabaikan.
2. **Rencana sebelum eksekusi.** Perubahan apa pun dimulai dengan rencana
   tertulis singkat yang bisa ditinjau manusia.
3. **Perubahan kecil dan terverifikasi.** Satu commit = satu tujuan yang jelas.
   Jangan mencampur refactor dengan perbaikan bug.
4. **Jangan menebak.** Bila informasi kurang (path folder Android, isi DB,
   keputusan bisnis), berhenti dan bertanya.
5. **Jujur soal verifikasi.** Jangan pernah menulis "test lulus" atau "sudah
   diuji" untuk sesuatu yang tidak benar-benar dijalankan.

## Urutan wajib setiap tugas

| # | Langkah | Keluaran |
| ---: | --- | --- |
| 1 | **Orientasi** — baca dokumen sesuai jenis tugas (tabel di bawah) | Daftar berkas kode yang relevan |
| 2 | **Klasifikasi risiko** — tentukan Rendah/Sedang/Tinggi/Kritis | Satu baris tingkat risiko + alasan |
| 3 | **Rencana** — isi template rencana | Rencana yang ditampilkan ke pengguna |
| 4 | **Implementasi** — ubah kode/dokumen sesuai rencana | Diff yang fokus |
| 5 | **Verifikasi** — jalankan tingkat verifikasi yang sesuai | Bukti: perintah + hasil |
| 6 | **Sinkron dokumentasi** — pakai matriks docs | Dokumen yang ikut berubah |
| 7 | **Laporan** — ringkas, sebut yang belum terverifikasi | Ringkasan + langkah lanjut |

Langkah 1–3 wajib ditampilkan sebelum menulis berkas, kecuali tugasnya sepele
(perbaikan salah ketik di satu dokumen) atau pengguna sudah menyetujui rencana
pada pesan sebelumnya.

## Orientasi per jenis tugas

| Jenis tugas | Dokumen minimal yang dibaca |
| --- | --- |
| Semua tugas | `00-project-map.md`, `11-ai-workflow.md` (berkas ini), `12-status.md` |
| Keputusan/arsitektur | `99-decisions.md` |
| Menyentuh route/endpoint | `06-api.md`, `03-architecture.md`, `app/Config/Routes.php` |
| Menyentuh auth/filter/role | `07-security.md`, `03-architecture.md` (§ Peran) |
| Menyentuh data/skema | `04-domain-and-data.md`, `app/Database/Migrations/` |
| Menyentuh alur fitur | `05-flows.md` |
| Menyentuh config/env/dependency | `02-getting-started.md`, `08-operations.md` |
| Menyentuh test/CI | `09-testing.md` |
| Merencanakan perbaikan besar | `10-suggestions.md` (hindari mengulang usulan yang sudah ada) |

## Klasifikasi risiko

| Tingkat | Contoh | Syarat tambahan |
| --- | --- | --- |
| **Rendah** | Dokumentasi, komentar, teks view, CSS | Lint + tinjauan manual |
| **Sedang** | Controller/model non-auth, query, validasi form, view fungsional | Verifikasi L1–L2 + skenario manual yang disebut di laporan |
| **Tinggi** | `AuthGuard`/`AuthToken`, role, upload, webhook bank, migrasi, kontrak `/api/*` | Rencana disetujui dulu, verifikasi maksimal yang tersedia, `07-security.md` + `06-api.md` diperbarui, risiko dicatat |
| **Kritis** | Hapus data/migrasi `down()`, hapus banyak berkas, ubah secret, force push, deploy, `git reset` | Konfirmasi eksplisit pengguna per langkah; jangan dijalankan atas inisiatif sendiri |

Tingkat risiko ditulis di awal laporan, mis. `Risiko: Tinggi (menyentuh auth)`.

## Template rencana

```text
Tujuan     : <satu kalimat, hasil yang diinginkan>
Risiko     : <Rendah|Sedang|Tinggi|Kritis> — <alasan>
Berkas     : <daftar berkas yang akan diubah/dibuat>
Langkah    : <3–6 butir ringkas>
Verifikasi : <perintah/uji yang akan dijalankan>
Docs       : <dokumen yang akan diperbarui, lihat matriks>
Di luar scope : <hal yang sengaja tidak dikerjakan>
```

## Aturan implementasi

- Ikuti struktur, penamaan, dan pola berkas di sekitarnya. Jangan memperkenalkan
  gaya baru tanpa alasan.
- Jangan refactor di luar scope tugas; catat sebagai usulan ke
  `10-suggestions.md`.
- Jangan menghapus atau menimpa berkas yang tampak seperti pekerjaan pengguna
  yang belum di-commit. Periksa `git status` dan `git diff` lebih dulu.
- Jangan mengubah `.env`, `writable/*`, `public/uploads/*`, atau `build/`.
- Jangan membuat commit atas inisiatif sendiri. Stage dan commit hanya bila
  diminta.
- Perubahan kontrak `/api/*` wajib disertai pembaruan `docs/06-api.md` dan, bila
  memungkinkan, test pengunci kontrak — aplikasi Android bergantung padanya.
- Bila menemukan bug atau risiko di luar scope: jangan diam-diam memperbaikinya.
  Catat di laporan dan, bila relevan, tambahkan ke `07-security.md` /
  `10-suggestions.md` setelah disetujui.

## Verifikasi

| Tingkat | Perintah | Catatan |
| --- | --- | --- |
| **L0 — dokumen** | `php spark docs:check` | Wajib bila menyentuh `docs/` atau `AGENTS.md` |
| **L1 — lint** | `php -l <berkas yang diubah>` | Wajib untuk setiap berkas PHP yang disentuh; dijalankan juga oleh CI |
| **L2 — metadata** | `composer validate --no-check-publish` | Wajib bila `composer.json`/lock berubah; dijalankan juga oleh CI |
| **L3 — test** | `composer test` | 152 test, 484 assertion (SQLite fixture); dijalankan juga oleh CI |
| **L4 — manual** | Buka route terkait, jalankan skenario | Sebut langkah persisnya di laporan |

Aturan pelaporan verifikasi:

- Tulis perintah yang dijalankan beserta hasil ringkasnya.
- Bila L3 tidak bisa dijalankan, tulis alasannya dan sebutkan pengganti yang
  dipakai.
- Bila ada yang tidak diverifikasi, tulis eksplisit di bagian
  "Belum terverifikasi" pada laporan.

## Matriks sinkron dokumentasi

| Perubahan | Dokumen wajib diperbarui |
| --- | --- |
| Route/handler baru atau berubah | `06-api.md`; `03-architecture.md` bila modul baru |
| Kontrak `/api/*` | `06-api.md`, `00-project-map.md`, test pengunci kontrak |
| Auth, filter, role, secret | `07-security.md`, `03-architecture.md` (§ Peran) |
| Skema, migrasi, seed, tabel runtime | `04-domain-and-data.md` |
| Alur bisnis end-to-end | `05-flows.md` |
| Key `.env`/config baru | `02-getting-started.md`; `07-security.md` bila secret |
| Dependency, Docker, deployment, CI | `02-getting-started.md`, `08-operations.md` |
| Suite/strategi test | `09-testing.md` |
| Risiko atau utang teknis baru | `07-security.md` + `10-suggestions.md` |
| Struktur folder/penamaan modul | `00-project-map.md`, `03-architecture.md` |
| Berkas dokumentasi baru | `00-indeks.md`, `AGENTS.md` (bagian "Mulai dari sini") |

## Definition of Done

Sebuah tugas dinyatakan selesai hanya bila semua butir ini terpenuhi:

- [ ] Rencana ditampilkan dan sesuai dengan hasil akhir (atau penyimpangannya
      dijelaskan).
- [ ] Diff hanya menyentuh berkas yang relevan; tidak ada perubahan tak sengaja.
- [ ] `php -l` bersih untuk setiap berkas PHP yang diubah.
- [ ] `php spark docs:check` bersih bila dokumentasi disentuh.
- [ ] Verifikasi L3 dijalankan, atau alasannya dinyatakan jelas.
- [ ] CI hijau (`.github/workflows/ci.yml`) atau penyebab merahnya dijelaskan.
- [ ] Baris matriks docs di atas sudah diterapkan.
- [ ] Risiko baru dicatat di `07-security.md` dan/atau `10-suggestions.md`.
- [ ] `git status` bersih atau sisanya dijelaskan.
- [ ] Laporan memuat: ringkasan perubahan, hasil verifikasi, dan bagian
      "Belum terverifikasi" (boleh ditulis "tidak ada").

## Format commit

```text
<tipe>: <ringkasan imperatif, <= 72 karakter>

- <butir perubahan>
- <dokumen yang diperbarui>
```

Tipe: `feat`, `fix`, `security`, `docs`, `test`, `chore`, `refactor`.
Satu commit = satu tujuan. Jangan menggabungkan perbaikan keamanan dengan
perubahan kosmetik.

## Kapan wajib berhenti dan bertanya

- Perubahan menyentuh auth, role, atau kontrak `/api/*` yang sudah dipakai.
- Perlu menghapus berkas, data, atau menjalankan migrasi `down()`.
- Instruksi bertentangan dengan dokumen ini (mis. minta commit langsung tanpa
  verifikasi).
- Informasi kunci belum ada (path folder Android, kredensial, keputusan bisnis).
- Ditemukan perbedaan besar antara dokumen dan kode yang tidak bisa diputuskan
  sendiri.

## Batasan yang harus disadari AI

- Suite test tersedia (`tests/`, 152 test) tetapi belum mencakup seluruh
  `/api/*`; jangan menganggap "test hijau" berarti semua aman.
- Isi database, data produksi, dan `public/uploads/` tidak tersedia di checkout.
- Cek role inline masih tersisa di beberapa controller (lapisan kedua) di
  samping matriks `RoleFilter` (lihat `03-architecture.md`).
- Sebagian route backoffice masih hanya `authGuard`; endpoint `/api/*` per-ID
  sudah memakai `authToken` + kepemilikan. Jangan menganggap route yang
  terdaftar otomatis aman atau berfungsi.
