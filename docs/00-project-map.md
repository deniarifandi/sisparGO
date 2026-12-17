# 00 — Peta Proyek (wajib dibaca AI dan developer baru)

> Jika kamu AI yang ditugaskan mengerjakan proyek ini, mulai dari berkas ini,
> lalu lanjut ke [00-indeks.md](00-indeks.md).

## Folder ini = backend web + API (bukan aplikasi Android)

- Lokasi: `C:\xampp\htdocs\sisparGO` — Dishub **Kota Bogor** (nama legacy:
  `dishub2026` / SISPARMA).
- Isi: aplikasi web CodeIgniter 4 — backoffice admin Dishub, portal
  pendaftaran publik, dan **JSON API yang dikonsumsi aplikasi Android**.
- Kode sumber kebenaran: `app/Config/Routes.php` (semua route),
  `app/Controllers/` (logika HTTP), `app/Models/` (data).

## Aplikasi Android = repo terpisah

- Status (2026-12-15): aplikasi Flutter Android ada di
  `C:\xampp\htdocs\sispargo-android` (repo
  `https://github.com/deniarifandi/sispargo-app.git`, package
  `com.dishubkotabogor.sispargo`, nama aplikasi **SISPARGO**, versi
  `2.0.0+19`). Detail integrasi, versi, dan FCM ada di
  [13-mobile-app.md](13-mobile-app.md).
- Android hanya berkomunikasi dengan folder ini lewat HTTP JSON ke grup route
  `/api/*` dan endpoint mobile `kendala/*` (kontrak: [06-api.md](06-api.md)).
  Android tidak membaca database langsung dan tidak memakai file di sini
  selain lewat API.
- Alamat backend produksi Android: `https://sispargo.sinarumi.co.id/`.
  Untuk development lokal XAMPP: `app.baseURL` dari `.env`
  (`http://localhost/sisparGO/public/`, emulator Android memakai
  `http://10.0.2.2/sisparGO/public/`).

## Kontrak integrasi web ↔ Android (ringkas)

| Kebutuhan Android | Endpoint di folder ini | Auth |
| --- | --- | --- |
| Login + ganti password awal | `POST /api/loginapp`, `POST /api/loginapp/ganti-password-awal` | — |
| Transaksi, tagihan, detail VA | `GET /api/listTransaksiApp/{id}\|listTagihanApp/{id}\|detailVaApp/{id}` | `authToken` + kepemilikan ID |
| Potensi vs realisasi | `GET /api/transaksi/va/{va}/potensi-realisasi[/tahunan]` (`{va}` angka) | `authToken` + kepemilikan VA |
| Profil, target, KTA, perpanjangan | `GET/POST /api/profilApp\|targetSetoranApp\|kta/perpanjangan/...` | `authToken` + kepemilikan ID |
| Pendaftaran anggota | `POST /api/pendaftaran-anggota*` | — |
| Kendala lapangan | `GET kendala/getvalist\|getdata/{id}`, `history/{va}`, `POST kendala/upload` | `authToken` + kepemilikan |
| Upload dokumen | `POST /api/upload/{jenis}` | sesi admin role 0–3 / sesi pendaftaran pemilik NIK |
| Push + chat | `POST /api/device-token`, `/api/chat/*` | `authToken` |
| Integrasi bank (belum aktif) | `POST /api/v1.0/transfer-va/va-notify` | signature bank (ditolak 503 selama nonaktif) |

Tabel di atas hanya ringkasan. Kontrak lengkap (path, auth, bentuk respons)
ada di [06-api.md](06-api.md); bila keduanya berbeda, periksa kode lalu perbarui
`06-api.md`.

Detail tiap alur: [05-flows.md](05-flows.md). Risiko endpoint terbuka:
[07-security.md](07-security.md). Saran mengamankan: [10-suggestions.md](10-suggestions.md).

## Folder tetangga di `C:\xampp\htdocs` (jangan tertukar)

| Folder | Isi | Hubungan |
| --- | --- | --- |
| `sisparGO/` | **Proyek ini** (backend web + API) | Kerja di sini untuk backend |
| `dishub2026/` | Salinan CodeIgniter lain (varian legacy/deploy) | Jangan edit kecuali sadar bedanya |
| `sisparma/` | Salinan CodeIgniter lain | Sama — bukan folder ini |
| `dashboard/` | Tool lain (bukan proyek) | Abaikan |

## Aturan orientasi untuk AI

1. Tugas backend/web → kerjakan di folder ini saja.
2. Tugas aplikasi Android → minta path folder Android bila belum diisi di atas.
3. Tugas yang menyentuh keduanya → ubah kontrak (`Routes.php` + controller)
   dan dokumentasikan di `docs/06-api.md` agar kedua sisi sinkron.
4. Sumber kebenaran perilaku = kode, bukan dokumen. Bila berbeda, perbarui
   dokumennya.
5. Ikuti alur kerja wajib di [11-ai-workflow.md](11-ai-workflow.md):
   orientasi → klasifikasi risiko → rencana → implementasi → verifikasi →
   sinkron docs → laporan.
