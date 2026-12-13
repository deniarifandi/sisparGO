# 09 — Pengujian (Testing)

## Status saat ini (2026-12-13)

- **Folder `tests/` tidak ada** di checkout ini. `.gitignore` meng-ignore
  `/tests`, dan `git ls-files tests` kosong — jadi suite uji tidak ikut
  ter-version.
- `composer test` (alias `phpunit`) **gagal** saat ini:
  `Test directory "C:\xampp\htdocs\sisparGO\./tests" not found`.
- CI (`.github/workflows/ci.yml`) tetap hijau selama `tests/` belum ada: job
  `lint` menjalankan `composer validate` + `php -l`, sedangkan job `tests` hanya
  menulis notice bahwa suite dilewati.
- Konfigurasi [phpunit.xml.dist](../phpunit.xml.dist) sudah ada: suite `App`
  atas `./tests`, bootstrap `system/Test/bootstrap.php`, `failOnRisky` +
  `failOnWarning` aktif, log ke `build/logs/`.
- Klaim baseline "61 test / 114 assertion" tidak dapat diverifikasi dan tidak
  ada berkasnya di repo. Jangan dipakai sebagai bukti rilis sampai `tests/`
  dipulihkan.

## Strategi (setelah `tests/` dipulihkan)

- **Unit**: filter/validasi murni (`tests/unit/`), mis. `AuthGuard`,
  `AuthToken`, validasi webhook.
- **Feature**: permukaan route + DB (`tests/feature/`).
- **Manual**: skenario DB-heavy environment-spesifik (`tests/manual/`,
  TIDAK otomatis).

## Cara menjalankan

```bash
composer test
# atau
vendor/bin/phpunit
```

Perintah di atas hanya berhasil setelah folder `tests/` dibuat atau dipulihkan.
Sementara itu, verifikasi minimal yang bisa dilakukan:

```bash
php -l app/Config/Routes.php
composer validate
```

## Gap yang diketahui

- Belum ada test untuk otorisasi `/api/*` (mayoritas tanpa `authToken`).
- Belum ada test untuk endpoint kendala, termasuk endpoint keputusan admin
  yang saat ini publik.
- Alur `register` publik dan impor CSV minim test karakterisasi.
- Belum ada test yang mengunci matriks role karena pengecekan role masih
  inline dan tidak seragam.
- Bila kontrak `/api/*` berubah untuk aplikasi Android, tambah/ubah test
  pengunci kontrak agar kedua sisi tidak diam-diam tidak sinkron.
- Rencana: tambah test karakterisasi tiap kali logika dipindah ke service
  layer (lihat [10-suggestions.md](10-suggestions.md)).
