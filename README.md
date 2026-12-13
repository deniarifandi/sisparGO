# sisparGO

Sistem informasi pengelolaan retribusi parkir Dinas Perhubungan Kota Malang
(nama legacy: `dishub2026` / SISPARMA). Backend web CodeIgniter 4 + JSON API
untuk aplikasi mobile (Android: direncanakan, folder terpisah).

> **AI dan developer baru:** mulai dari [`AGENTS.md`](AGENTS.md), lalu
> [`docs/00-project-map.md`](docs/00-project-map.md) (peta backend vs Android).

## Mulai cepat

```bash
composer install
cp env .env            # template bernama `env`; isi app.baseURL, database.*, kredensial integrasi
php spark migrate      # hanya untuk database kosong
php spark serve        # atau arahkan DocumentRoot ke public/
```

Panduan lengkap: [`docs/02-getting-started.md`](docs/02-getting-started.md).
Indeks dokumentasi: [`docs/00-indeks.md`](docs/00-indeks.md).

## Struktur

| Direktori | Isi |
| --- | --- |
| `app/` | Controllers, Models, Filters, Libraries, Services, Views, Migrations |
| `public/` | Document root (`index.php`, assets, uploads runtime) |
| `docs/` | Dokumentasi proyek (arsitektur, alur, API, keamanan, operasi, testing) |
| `tests/` | PHPUnit (unit + feature) — **belum ada di checkout ini** (di-ignore `.gitignore`) |
| `system/` | Framework CodeIgniter 4 (jangan edit langsung) |
| `writable/` | Cache/log/session runtime |

## Framework

Dibangun di atas CodeIgniter 4. Syarat server: PHP 8.1+ dengan ekstensi
`intl`, `mbstring`, `mysqlnd`, `curl`, `json`. Panduan framework:
<https://codeigniter.com/user_guide/>.

## Lisensi

Kode framework CI4 mengikuti lisensi upstream MIT (`LICENSE`). Ketentuan kode
bisnis internal mengikuti kebijakan pemilik proyek.
