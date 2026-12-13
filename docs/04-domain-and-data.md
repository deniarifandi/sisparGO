# 04 — Domain dan Data

## Entitas inti

| Entitas | Tabel/model | Keterangan |
| --- | --- | --- |
| User backoffice | `users` | `user_id`, `username`, `password` (hash), `role`, `nama` |
| Remember token | `auth_remember_tokens` | `selector`, `token_hash` (SHA-256), `expires_at`, `user_id` |
| Anggota/jukir | `dishub_anggota` (`DishubAnggotaModel`) | Master anggota; dipakai login app via `anggota_id` |
| Titik parkir | `dishub_titpar` (`DishubTitparModel`) | Master titik; kolom `jenis_kendaraan`, `surat_penunjukan`, dst. |
| Penugasan/shift | grup titpar (`Titpargrup`) | Relasi anggota–titpar, koordinator, shift |
| Potensi | (`PotensiModel`) | Target per titik parkir + riwayat (`potensi_riwayat`) |
| Tagihan/transaksi | `TagihanModel`, `TransaksiModel` | Tagihan dan pembayaran VA |
| VA owner | (`VaOwnerModel`) | Pemetaan VA ke pemilik/titik |
| Registrasi | `RegisterModel`, `RegisterAnggotaModel`, `RegisterTitparModel`, `pengajuan_pendaftaran_anggota`, `pendaftaran_history` | Staging publik + audit verifikasi |
| Perangkat push | `device_push_tokens` | Token FCM per perangkat (didaftarkan aplikasi Android) |
| Dokumen legal | `legal_documents` | Dokumen backoffice + API publik |

## Migrasi (14 berkas, Sep–Okt 2026)

Lokasi: `app/Database/Migrations/`. Urutan kronologis:

1. `...-000001_CreateAuthRememberTokens` — tabel remember-me.
2. `...-000002_CreatePotensiRiwayat` — riwayat potensi.
3. `...-000003_AddJenisKendaraanToDishubTitpar`.
4. `...-000005_CreatePengajuanPendaftaranAnggota`.
5. `...-000006_AddPendaftaranReviewAudit`.
6. `...-000007_CreatePendaftaranHistory`.
7. `...-000008_LinkApprovedRegistrationAccounts`.
8. `...-000009_HashLegacyDefaultPasswords` — hash ulang password legacy.
9. `...-000001_CreateLegalDocuments` (+ adaptasi `..._AdaptLegalDocumentsToSispargo`).
10. `...-000002_CreateDevicePushTokens`.
11. `...-000001_AddDikelolaDishubRetritype`.
12. `...-000001_AddAdminUtamaRole` — role 2.
13. (Lihat folder migrasi untuk nama berkas persis; `Seeds/` berisi 1 seeder.)

Aturan: database kosong → `php spark migrate`. Database dari dump → catat
baseline migrasi yang sudah tercakup dump sebelum migrasi lanjutan. Berkas
sekali pakai di root: `kta_perpanjangan.sql`.

## Data runtime (bukan source)

- `writable/` — cache, log, session, upload runtime.
- `public/uploads/` — dokumen dan foto pengguna, mis. `anggota_foto` (ribuan
  berkas), `qrcode`, `kk`, `foto_ktp/kk`, `foto_tampak_depan/samping`,
  `kesanggupan`, `keberatan`, `denah`, `survey`, `berita_acara`,
  `penunjukan`, `persetujuan`. Jangan commit; backup terpisah; sanitasi
  sebelum dipakai di luar produksi.
- `sisparGO.zip` (~20 MB) di root adalah salinan beku proyek — arsipkan atau
  hapus setelah basi, jangan diedit di tempat.
