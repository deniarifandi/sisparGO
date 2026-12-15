# Indeks Dokumentasi

> Ini BUKAN readme proyek — readme proyek hanya satu, di
> [`README.md`](../README.md) (root). Berkas ini murni daftar isi folder
> `docs/`.
>
> AI dan developer baru WAJIB mulai dari [00-project-map.md](00-project-map.md):
> peta lokasi proyek (folder ini = backend web + API; aplikasi Android ada di
> folder terpisah). Lalu kembali ke indeks ini.

Struktur folder ini mengikuti praktik dokumentasi standar (gaya arc42 +
Diátaxis): setiap berkas punya satu tujuan — ringkasan, panduan, penjelasan,
atau referensi. Mulai dari [01-overview.md](01-overview.md) untuk gambaran
umum, atau dari [02-getting-started.md](02-getting-started.md) untuk langsung
menjalankan aplikasi.

## Peta dokumen

| Berkas | Isi | Jenis |
| --- | --- | --- |
| [00-project-map.md](00-project-map.md) | Lokasi proyek: backend vs Android, kontrak integrasi | Wajib baca |
| [01-overview.md](01-overview.md) | Visi, ruang lingkup, stakeholder, glosarium | Penjelasan |
| [02-getting-started.md](02-getting-started.md) | Prasyarat, instalasi, konfigurasi `.env`, database | Panduan |
| [03-architecture.md](03-architecture.md) | Gaya arsitektur, siklus request, modul, peran | Penjelasan |
| [04-domain-and-data.md](04-domain-and-data.md) | Entitas domain, migrasi, seed, data runtime | Referensi |
| [05-flows.md](05-flows.md) | Alur end-to-end + diagram sekuens tiap fitur | Penjelasan |
| [06-api.md](06-api.md) | Katalog endpoint web, backoffice, mobile, webhook | Referensi |
| [07-security.md](07-security.md) | Kontrol auth, secret, batasan trust, risiko | Penjelasan |
| [08-operations.md](08-operations.md) | Deploy, Docker, log, backup, maintenance | Panduan |
| [09-testing.md](09-testing.md) | Strategi uji, suite, cara menjalankan | Panduan |
| [10-suggestions.md](10-suggestions.md) | Saran refactor, keamanan, dan DX lanjutan | Usulan |
| [11-ai-workflow.md](11-ai-workflow.md) | Alur kerja AI, klasifikasi risiko, verifikasi, DoD | Wajib baca |
| [12-status.md](12-status.md) | Kondisi terkini, fitur nonaktif, pekerjaan terbuka | Wajib baca |
| [13-mobile-app.md](13-mobile-app.md) | Integrasi Android, versi aplikasi, FCM, fitur ditunda | Referensi |
| [99-decisions.md](99-decisions.md) | Keputusan teknis final (ADR ringan) | Referensi |

Kontrak mesin untuk aplikasi Android: [openapi.yaml](openapi.yaml) (OpenAPI
3.0.3, pasangan dari [06-api.md](06-api.md)).

Sumber kebenaran untuk perilaku adalah kode di `app/`, `public/`, dan
`app/Config/Routes.php`. Jika dokumen dan kode berbeda, kode yang menang —
perbarui dokumennya.

## Konvensi

- Jalur berkas ditulis sebagai tautan relatif repo, mis. `app/Filters/AuthGuard.php`.
- `GET /login` berarti method + path URL relatif terhadap `app.baseURL`.
- Kata "harus" = wajib (setup/keamanan); "sebaiknya" = rekomendasi.
