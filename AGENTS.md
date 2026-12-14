# AGENTS.md — Panduan AI untuk repo ini

## Proyek apa ini

Backend web CodeIgniter 4 + JSON API di `C:\xampp\htdocs\sisparGO`
(sisparGO / Dishub Kota Bogor; nama legacy: `dishub2026`, SISPARMA).
Aplikasi Android **belum dibuat** — saat dibangun nanti, ia menjadi client
dari `/api/*` milik repo ini.

## Protokol sesi baru (wajib)

Sesi AI baru — termasuk setelah pengguna membuka percakapan baru — harus:

1. **Orientasi**: baca `docs/00-project-map.md`, `docs/00-indeks.md`, dan
   `docs/11-ai-workflow.md`, lalu dokumen topik yang akan disentuh
   (tabel orientasi ada di `11-ai-workflow.md`).
2. **Umumkan**: di balasan pertama tulis `Dokumen dibaca: ...`, tingkat risiko
   (Rendah/Sedang/Tinggi/Kritis), dan rencana singkat.
3. **Jangan menulis kode sebelum rencana ditampilkan**, kecuali perbaikan
   sepele satu baris (typo/tautan).
4. **Verifikasi**: `composer test` (118 test) + `php spark docs:check` bila
   dokumentasi disentuh.
5. **Laporkan** perubahan, hasil verifikasi, dan bagian "Belum terverifikasi".

Bila instruksi pengguna bertentangan dengan alur ini, ikuti
`docs/11-ai-workflow.md` dan sebutkan alasannya.

## Mulai dari sini

1. Baca `docs/00-project-map.md` (peta lokasi + aturan orientasi).
2. Baca `docs/11-ai-workflow.md` (alur kerja wajib, risiko, verifikasi, DoD).
3. Indeks lengkap: `docs/00-indeks.md` (`00`–`11`: peta proyek, overview, setup,
   data, alur, katalog API, keamanan, operasi, testing, saran, alur kerja AI).
4. Sumber kebenaran perilaku = kode (`app/Config/Routes.php`,
   `app/Controllers/`, `app/Models/`). Bila dokumen dan kode berbeda,
   kode menang — lalu perbarui dokumennya.

## Alur kerja wajib

Ikuti urutan ini untuk setiap tugas (detail + template: `docs/11-ai-workflow.md`):

1. **Orientasi** — baca dokumen sesuai jenis tugas.
2. **Klasifikasi risiko** — Rendah / Sedang / Tinggi / Kritis.
3. **Rencana** — tujuan, risiko, berkas, langkah, verifikasi, docs, luar scope.
   Tampilkan sebelum menulis berkas.
4. **Implementasi** — perubahan kecil, ikuti pola sekitar, jangan refactor di
   luar scope.
5. **Verifikasi** — `php -l` untuk tiap berkas PHP yang diubah dan
   `composer test` (118 test).
6. **Sinkron dokumentasi** — pakai matriks docs di `docs/11-ai-workflow.md`.
7. **Laporan** — ringkasan, hasil verifikasi, dan bagian "Belum terverifikasi".

## Aturan kerja

- Tugas backend/web → kerjakan di repo ini saja.
- Perubahan kontrak `/api/*` → update `docs/06-api.md` + test pengunci
  kontrak, karena aplikasi Android (mendatang) bergantung padanya.
- Jangan commit `.env`, `writable/*` runtime, `public/uploads/*`,
  `sisparGO.zip`, `build/`.
- Jangan commit atas inisiatif sendiri; stage/commit hanya bila diminta.
- Risiko atau bug di luar scope: laporkan, jangan perbaiki diam-diam.
- Verifikasi: `composer test` (118 test, SQLite fixture) untuk area yang
  disentuh; bila tidak bisa dijalankan, tulis alasannya di laporan.
