# AGENTS.md — Panduan AI untuk repo ini

## Proyek

Backend web CodeIgniter 4 + JSON API di `C:\xampp\htdocs\sisparGO`
(sisparGO / Dishub **Kota Bogor**; legacy: `dishub2026`, SISPARMA).
Aplikasi Android belum dibuat; nanti ia menjadi client `/api/*`.

## Protokol sesi baru (wajib)

1. **Orientasi**: baca `docs/00-project-map.md`, `docs/11-ai-workflow.md`,
   `docs/12-status.md`, lalu dokumen topik yang akan disentuh (tabel orientasi
   di `11-ai-workflow.md`). Untuk keputusan yang sudah final, baca
   `docs/99-decisions.md`.
2. **Umumkan** di balasan pertama: `Dokumen dibaca: ...`, tingkat risiko
   (Rendah/Sedang/Tinggi/Kritis), dan rencana singkat.
3. **Jangan menulis kode sebelum rencana ditampilkan** (kecuali typo/tautan
   satu baris).
4. **Verifikasi**: `php -l` berkas yang diubah, `composer test` (152 test / 484 assertion),
   `php spark docs:check` bila dokumentasi berubah.
5. **Laporkan** perubahan, hasil verifikasi, "Belum terverifikasi", dan
   perbarui `docs/12-status.md` bila status berubah.

Bila instruksi pengguna bertentangan dengan alur ini, ikuti
`docs/11-ai-workflow.md` dan sebutkan alasannya.

## Sumber kebenaran

Kode di `app/Config/Routes.php`, `app/Controllers/`, `app/Models/` mengalahkan
dokumen. Bila berbeda, perbarui dokumennya. Daftar dokumen: `docs/00-indeks.md`.

## Perintah cepat

```bash
php spark ai:brief         # konteks ringkas: route, test, flag, migrasi
php spark docs:check       # berkas wajib, indeks, tautan
composer test              # 152 test
php spark migrate:status   # status migrasi
```

## Larangan

- Jangan mengubah `system/`, `vendor/`, atau runtime di `writable/`.
- Jangan commit `.env`, `public/uploads/*`, `build/`, `sisparGO.zip`.
- Jangan commit atas inisiatif sendiri; stage/commit hanya bila diminta.
- Jangan menjalankan ulang migrasi data `000009`, `000013`, `000014`.
- Jangan refactor di luar scope; laporkan temuan sebagai catatan.
- Perubahan kontrak `/api/*` wajib memperbarui `docs/06-api.md` + test.
