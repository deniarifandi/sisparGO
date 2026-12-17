# 04 — Domain dan Data

## Entitas inti

| Entitas | Tabel/model | Keterangan |
| --- | --- | --- |
| User backoffice | `users` | `user_id`, `username`, `password` (hash), `role`, `nama`. **Tidak ada migrasi di repo**; skema berasal dari dump lama |
| Token API mobile | `api_tokens` | `token` → `user_id`, dipakai `AuthToken`; migrasi `2026-12-14-000001_CreateApiTokens`. Periksa dengan `php spark security:api-tokens` |
| Remember token | `auth_remember_tokens` | `selector`, `token_hash` (SHA-256), `expires_at`, `user_id` |
| Anggota/jukir | `dishub_anggota` (`DishubAnggotaModel`) | Master anggota; dipakai login app via `anggota_id` |
| Titik parkir | `dishub_titpar` (`DishubTitparModel`) | Master titik; kolom `jenis_kendaraan`, `surat_penunjukan`, dst. |
| Penugasan/shift | relasi grup titpar (controller `Titpargrup`) | Relasi anggota–titpar, koordinator, shift |
| Potensi | (`PotensiModel`) | Target per titik parkir + riwayat (`potensi_riwayat`) |
| Tagihan/transaksi | `TagihanModel`, `TransaksiModel` | Tagihan dan pembayaran VA |
| VA owner | (`VaOwnerModel`) | Pemetaan VA ke pemilik/titik |
| Registrasi | `RegisterModel`, `RegisterAnggotaModel`, `RegisterTitparModel`, `pengajuan_pendaftaran_anggota`, `pendaftaran_history` | Staging publik + audit verifikasi |
| Perangkat push | `device_push_tokens` | Token FCM per perangkat (didaftarkan aplikasi Android) |
| Dokumen legal | `legal_documents` | Dokumen backoffice + API publik |
| Manifest versi Android | `app_version` | Satu baris (`id=1`): versi terbaru/minimum, `store_url`, pesan; dikelola dari `/app-version` |

## Migrasi (17 berkas, Sep–Des 2026)

Lokasi: `app/Database/Migrations/`. Urutan kronologis (nama berkas persis):

1. `2026-09-16-000001_CreateAuthRememberTokens` — tabel remember-me.
2. `2026-09-30-000002_CreatePotensiRiwayat` — riwayat potensi.
3. `2026-10-14-000003_AddJenisKendaraanToDishubTitpar`.
4. `2026-10-19-000004_AddSuratPenunjukanToDishubTitpar`.
5. `2026-10-19-000005_CreatePengajuanPendaftaranAnggota`.
6. `2026-10-19-000006_AddPendaftaranReviewAudit`.
7. `2026-10-19-000007_CreatePendaftaranHistory`.
8. `2026-10-19-000008_LinkApprovedRegistrationAccounts`.
9. `2026-10-19-000009_HashLegacyDefaultPasswords` — no-op sejak 2026-12-15 (password legacy di-upgrade saat login berhasil).
10. `2026-10-20-000001_CreateLegalDocuments`.
11. `2026-10-22-000002_CreateDevicePushTokens`.
12. `2026-10-23-000001_AddDikelolaDishubRetritype`.
13. `2026-10-24-000001_AddAdminUtamaRole` — role 2.
14. `2026-10-27-000001_AdaptLegalDocumentsToSispargo`.
15. `2026-12-14-000001_CreateApiTokens` — token Bearer mobile (idempotent;
    database lama yang sudah punya tabel tidak diubah).
16. `2026-12-15-000001_CreateAppVersion` — tabel `app_version` untuk manifest
    versi aplikasi Android (dikelola dari halaman `/app-version`).
17. `2026-12-17-000001_SyncPrivacyLegalDocument` — menyelaraskan baris
    `privacy` di `legal_documents` dengan halaman `/privacypolicy`
    (`effective_date` 2026-12-15); idempotent update/insert.

Folder `Seeds/` saat ini **hanya berisi `.gitkeep`** — belum ada seeder.

Aturan: database kosong → `php spark migrate`. Database dari dump → catat
baseline migrasi yang sudah tercakup dump sebelum migrasi lanjutan. Berkas
sekali pakai di root: `kta_perpanjangan.sql`.

## Data runtime (bukan source)

- `writable/` — cache, log, session, upload runtime.
- `public/uploads/` (tidak ada di checkout ini; di-ignore Git) — dokumen dan foto pengguna, mis. `anggota_foto` (ribuan
  berkas), `qrcode`, `kk`, `foto_ktp/kk`, `foto_tampak_depan/samping`,
  `kesanggupan`, `keberatan`, `denah`, `survey`, `berita_acara`,
  `penunjukan`, `persetujuan`. Jangan commit; backup terpisah; sanitasi
  sebelum dipakai di luar produksi.
- `sisparGO.zip` (salinan beku proyek) tidak ada di checkout ini. Bila muncul
  lagi, arsipkan atau hapus setelah basi; jangan diedit di tempat.
