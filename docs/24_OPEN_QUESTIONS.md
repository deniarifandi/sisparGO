# 24. Open Questions / Keputusan

Daftar pertanyaan yang harus diputuskan sebelum/during refactor. Tandai status saat jawaban didapat.

## Keamanan & akses

1. **Route kendala publik vs admin** (`/kendala/*`): endpoint mana yang memang dipakai publik/mobile tanpa login? mana yang wajib `authGuard` + role? **Sementara diputuskan:** backoffice/admin -> `authGuard`; mutasi/kelola -> `role:0,1,2,3`; endpoint app jukir tetap publik sampai skema token siap.
2. **`/anggota/public`**: masih dipakai? jika ya, field apa saja yang boleh diekspos (hindari NIK/alamat/HP penuh).
3. **Webhook Bank Jatim signature mode**: pakai Asymmetric (RSA) atau Symmetric (HMAC) sesuai kontrak production? source of truth spec?
4. **Credential rotation**: apakah kredensial Bank Jatim/WA/FCM yang pernah ada di kode sudah dirotasi?

## Role & organisasi

5. **Model role final**: kode saat ini 0-4 (Superadmin, Supervisor, Admin Utama, Admin, Pengawas). Apakah ini resmi? label mana yang dipakai bisnis?
6. **Hak akses per role**: siapa boleh approve pendaftaran, approve kendala, ubah potensi, export, kelola user, akses command center? **Keputusan sementara kendala:** approve/reject/ubah potongan = role 0-3; role 4 (Pengawas) hanya melihat.

## Integrasi & kompatibilitas

7. **Mobile app aktif?** Endpoint `/api/loginapp`, `/api/listTransaksiApp/*`, dll. masih dipakai versi produksi?
8. **Backward compatibility**: boleh ubah response/payload API mobile atau harus 100% kompatibel?
9. **WhatsApp gateway**: provider/endpoint mana yang resmi dipakai? format payload stabil?
10. **FCM**: fitur push notif masih dipakai di app?

## Data & domain

11. **Prefix VA aktif**: `15088` dan `10325` keduanya aktif produksi?
12. **Karcis fisik**: modul `tiket` masih operasional atau akan dipensiunkan?
13. **Chat internal**: `chat_rooms/chat_messages` masih dipakai atau diganti WA saja?
14. **Sumber kebenaran pendaftaran**: tabel legacy `register*` masih dipakai bersamaan dengan `pengajuan_pendaftaran_anggota`?
15. **Field `dishub_anggota.koor_id`**: audit mencatat inkonsisten (catatan vs tabel). Cek DB live; apakah kolom ada & dipakai?

## Refactor eksekusi

16. **Lingkungan test/staging**: ada DB copy tersanitasi untuk uji refactor?
17. **Strategi release**: big bang atau bertahap per modul?
18. **Boleh tambah dependency?** (mis. Guzzle, PHPStan/Psalm) untuk hardening/testing.
19. **SLA downtime deploy**: perlu zero-downtime migration?

## Log keputusan

| Tanggal | Pertanyaan | Keputusan | Catatan |
|---|---|---|---|
| 2026-12-12 | Dokumentasi total | Dibuat ulang README + docs operasional; audit 01-24 dipertahankan sebagai referensi | Baseline refactor |
| 2026-12-13 | 12 migrasi pending | **Selesai di-baseline** (backup dulu, insert riwayat `migrations`, tanpa DDL). `migrate:status` bersih; `migrate` no-op | Backup `work/baseline/sispargo_backup_20261213_073504.sql`; prosedur di [DATABASE.md](DATABASE.md) |
| 2026-12-13 | Role approve kendala | Mutasi kendala dibatasi `role:0,1,2,3`; role 4 hanya lihat | Filter `app/Filters/RoleFilter.php`; bisa disesuaikan saat setup app final |
| 2026-12-13 | Karakterisasi test | Suite awal ditambahkan: webhook validation, RoleFilter, akses kendala, guard tahun API potensi-realisasi | `composer test` 61 test / 114 assertion OK; detail [TESTING.md](TESTING.md) |
