# 13 — Integrasi Aplikasi Android SISPARGO

Dokumen ini merangkum hubungan backend web/API dengan aplikasi Android agar
informasi yang tersebar di [00-project-map.md](00-project-map.md) dan
[06-api.md](06-api.md) tetap mudah ditelusuri.

## Lokasi dan identitas

| Item | Nilai |
| --- | --- |
| Folder lokal | `C:\xampp\htdocs\sispargo-android` |
| Repo | <https://github.com/deniarifandi/sispargo-app> |
| Package Android | `com.dishubkotabogor.sispargo` |
| Nama aplikasi | SISPARGO |
| Versi saat ini | `2.0.0+17` (`versionName` 2.0.0, `versionCode` 17) |
| Backend produksi | `https://sispargo.sinarumi.co.id/` |
| Backend API | `https://sispargo.sinarumi.co.id/api` |
| Dokumentasi versi Android | <https://github.com/deniarifandi/sispargo-app/blob/main/docs/APP_VERSION.md> |

Sumber kebenaran versi aplikasi ada di `pubspec.yaml` repo Android
(`version: x.y.z+build`). Backend menyimpan manifes pembaruan di tabel database
`app_version` (satu baris, `id=1`), dibaca `AppVersion::index` dan dikelola
melalui halaman backoffice `/app-version` (tombol **Versi Aplikasi** di
dashboard sebelah Login Attempts; `POST /app-version/save`, `role:0,1,2,3` +
CSRF).

## Manifest versi aplikasi

`GET /api/app/version` (publik, tanpa token) mengembalikan:

```json
{
  "status": true,
  "data": {
    "latest_version": "2.0.0",
    "latest_version_code": 17,
    "minimum_version_code": 10,
    "store_url": "https://play.google.com/store/apps/details?id=com.dishubkotabogor.sispargo",
    "message": "SISPARGO versi terbaru tersedia. Perbarui aplikasi untuk mendapatkan fitur dan perbaikan terbaru."
  }
}
```

Aturan sinkronisasi setiap rilis:

1. `latest_version` = bagian `x.y.z` di `pubspec.yaml`.
2. `latest_version_code` = angka setelah `+` di `pubspec.yaml`.
3. `minimum_version_code` = build minimum yang masih didukung; build lebih kecil
   akan diminta pembaruan wajib.
4. `store_url` memakai package `com.dishubkotabogor.sispargo` dan baru valid
   setelah aplikasi terbit di Play Store.
5. `message` memakai branding SISPARGO.

## Autentikasi dan kontrak API

- Login aplikasi: `POST /api/loginapp` (JSON `username`, `password`) →
  `status: true` + `user.token` (Bearer token per anggota di `api_tokens`).
- Password sementara: login mengembalikan HTTP `403` dengan
  `code: PASSWORD_CHANGE_REQUIRED`; aplikasi membuka halaman ganti password
  awal (`POST /api/loginapp/ganti-password-awal`).
- Endpoint data anggota (profil, transaksi, tagihan, VA, KTA, perpanjangan,
  kendala, chat, device token, perubahan profil, ringkasan retribusi) wajib
  `Authorization: Bearer <token>`; filter `AuthToken` juga memeriksa kepemilikan
  ID/VA.
- Endpoint publik: `/api/wilayah/*`, `/api/legal-documents`,
  `/api/app/version`, `/api/pendaftaran-anggota*`, dan login.
- Semua respons `/api/*` memakai amplop `status` boolean sesuai ADR-008
  ([99-decisions.md](99-decisions.md)); kontrak lengkap di
  [06-api.md](06-api.md) dan [openapi.yaml](openapi.yaml).
- Upload pendaftaran/KTA dan perubahan profil memakai `multipart/form-data`
  dengan nama field sesuai kontrak (lihat `06-api.md`).

## Push notification (FCM)

- Android: `android/app/google-services.json` untuk package
  `com.dishubkotabogor.sispargo`; file ini **diabaikan Git** dan tidak boleh
  di-commit.
- Backend: `.env`/environment produksi mengisi:
  - `FCM_PROJECT_ID`
  - `FCM_SERVICE_ACCOUNT_PATH` — path absolut file service account di luar web
    root dan di luar Git; harus bisa dibaca user PHP.
- Tabel `device_push_tokens` dibuat oleh migrasi
  `2026-10-22-000002_CreateDevicePushTokens`.
- Aplikasi mendaftarkan token FCM setelah login lewat `POST /api/device-token`
  (`Authorization: Bearer`, JSON `fid` dan `platform`). Backend mengirim
  notifikasi chat memakai FCM HTTP v1 (`FcmPushService`).
- Panduan langkah demi langkah ada di
  <https://github.com/deniarifandi/sispargo-app/blob/main/docs/FCM_SETUP.md>.

## Fitur yang ditunda

- **Inbox Surat** (`GET /api/inbox/letters`, `/{id}`, `/{id}/pdf`): belum ada
  endpoint, tabel, atau migrasi di backend. Tab Surat di Android saat ini
  disembunyikan; file `lib/pages/official_inbox_page.dart` disimpan sampai
  kontrak backend disepakati dan diimplementasikan.

## Checklist rilis mobile

1. Naikkan versi di `pubspec.yaml` repo Android atau jalankan
   `tool/build.ps1` (menaikkan build number otomatis).
2. Buka **Dashboard → Manajemen Pengguna → Versi Aplikasi** (`/app-version`)
   atau update tabel `app_version` di database, lalu simpan manifest baru.
3. Jalankan verifikasi backend (`composer test`, `php spark docs:check`) dan
   Android (`flutter analyze`, `flutter test`).
4. Build APK/AAB, unggah ke Play Store, lalu cek `GET /api/app/version` di
   produksi.
5. Uji login, ganti password awal, pembaruan versi, dan notifikasi chat dari
   perangkat nyata.
