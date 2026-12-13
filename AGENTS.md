# AGENTS.md — Panduan AI untuk repo ini

## Proyek apa ini

Backend web CodeIgniter 4 + JSON API di `C:\xampp\htdocs\sisparGO`
(sisparGO / Dishub Kota Malang; nama legacy: `dishub2026`, SISPARMA).
Aplikasi Android **belum dibuat** — saat dibangun nanti, ia menjadi client
dari `/api/*` milik repo ini.

## Mulai dari sini

1. Baca `docs/00-project-map.md` (peta lokasi + aturan orientasi).
2. Indeks lengkap: `docs/00-indeks.md` (`00`–`10`: peta proyek, overview, setup,
   data, alur, katalog API, keamanan, operasi, testing, saran).
3. Sumber kebenaran perilaku = kode (`app/Config/Routes.php`,
   `app/Controllers/`, `app/Models/`). Bila dokumen dan kode berbeda,
   kode menang — lalu perbarui dokumennya.

## Aturan kerja

- Tugas backend/web → kerjakan di repo ini saja.
- Perubahan kontrak `/api/*` → update `docs/06-api.md` + test pengunci
  kontrak, karena aplikasi Android (mendatang) bergantung padanya.
- Jangan commit `.env`, `writable/*` runtime, `public/uploads/*`,
  `sisparGO.zip`, `build/`.
- Verifikasi: `composer test` (atau `vendor/bin/phpunit`) untuk area yang
  disentuh.
