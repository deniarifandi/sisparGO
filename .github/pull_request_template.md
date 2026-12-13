## Ringkasan

<!-- Apa yang berubah dan mengapa. Satu paragraf singkat. -->

## Tingkat risiko

<!-- Pilih satu, lihat docs/11-ai-workflow.md § Klasifikasi risiko -->

- [ ] Rendah — dokumentasi, komentar, teks view
- [ ] Sedang — controller/model non-auth, query, validasi form
- [ ] Tinggi — auth, role, upload, webhook, migrasi, kontrak `/api/*`
- [ ] Kritis — hapus data, migrasi `down()`, ubah secret, deploy

Alasan: <!-- ... -->

## Verifikasi

- [ ] `php -l` bersih untuk setiap berkas PHP yang diubah
- [ ] `composer validate --no-check-publish`
- [ ] `composer test` dijalankan — hasil: <!-- atau alasan tidak dijalankan -->
- [ ] Uji manual — langkah: <!-- ... -->
- [ ] CI hijau (lint + PHPUnit)

## Dokumentasi

<!-- Centang yang diperbarui; lihat matriks di docs/11-ai-workflow.md -->

- [ ] `docs/06-api.md` — route atau kontrak `/api/*`
- [ ] `docs/07-security.md` — auth, role, secret, risiko baru
- [ ] `docs/04-domain-and-data.md` — skema, migrasi, seed
- [ ] `docs/05-flows.md` — alur bisnis
- [ ] `docs/02-getting-started.md` / `docs/08-operations.md` — config, deploy, CI
- [ ] `docs/00-indeks.md` — dokumen baru
- [ ] `docs/10-suggestions.md` — utang teknis atau usulan
- [ ] Tidak perlu diperbarui — alasan: <!-- ... -->

## Checklist

- [ ] Diff hanya menyentuh berkas yang relevan
- [ ] Tidak ada `.env`, `writable/*`, `public/uploads/*`, `sisparGO.zip`, `build/`
- [ ] Perubahan kontrak `/api/*` disertai update `docs/06-api.md` (dan test bila ada)
- [ ] Tidak ada refactor di luar scope
- [ ] Risiko atau bug di luar scope dilaporkan, bukan diperbaiki diam-diam

## Belum terverifikasi

<!-- Apa yang tidak diuji dan alasannya, atau tulis "tidak ada". -->
