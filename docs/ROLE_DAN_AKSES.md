# Role & Akses

Dokumen ini mendeskripsikan role **aktual** yang terlihat di kode saat ini, lalu target normalisasi untuk refactor.

## Role aktual (CONFIRMED dari kode)

Sumber: `app/Controllers/Home.php`, `app/Views/user/form.php`, `app/Views/user/index.php`.

| Kode | Label UI | Catatan perilaku |
|---:|---|---|
| 0 | Superadmin | Bisa reset pembatasan login; akses penuh pengelolaan user |
| 1 | Supervisor | Dibuat/dikelola oleh role lebih tinggi sesuai hierarki |
| 2 | Admin Utama | Bisa membuat user level bawah (sesuai guard) |
| 3 | Admin | Operasional |
| 4 | Pengawas | Pengawasan/monitoring |

### Catatan penting
- `docs/01_PROJECT_OVERVIEW.md` (audit lama) menyebut model 0-3; implementasi saat ini sudah memakai **0-4**. Ini contoh drift dokumen vs kode.
- Guard saat ini campuran: filter `authGuard` (session) + pengecekan role manual di controller/view.
- 2026-12-13: endpoint kendala backoffice/admin sudah di belakang `authGuard`. Mutasi/kelola kendala (`kendalaadmin`, `kendalaadminsave`, `kendala/approve`, `kendala/reject`, `kendala/updatePotongan`) memakai filter `role:0,1,2,3`, sehingga **Pengawas (4) hanya bisa melihat** dan tombol mutasi disembunyikan di UI. Endpoint app jukir masih publik tanpa token.

## Matriks akses (ringkas, as-is)

| Area | Superadmin (0) | Supervisor (1) | Admin Utama (2) | Admin (3) | Pengawas (4) | Publik/Integrasi |
|---|---:|---:|---:|---:|---:|---:|
| Login backoffice | Ya | Ya | Ya | Ya | Ya | - |
| Kelola user | Ya | Terbatas | Terbatas | Tidak | Tidak | - |
| Reset login attempts | Ya | Tidak | Tidak | Tidak | Tidak | - |
| Master data parkir/anggota/VA | Ya | Ya | Ya | Ya (sebagian) | Terbatas | - |
| Potensi/transaksi/tiket | Ya | Ya | Ya | Ya | Lihat/terbatas | - |
| Verifikasi pendaftaran | Ya | Ya | Ya | Ya | Terbatas | - |
| Kendala: lihat daftar | Ya | Ya | Ya | Ya | Ya | - |
| Kendala: tambah/approve/reject/ubah potongan | Ya | Ya | Ya | Ya | Tidak | - |
| Command center/dashboard internal | Ya | Ya | Ya | Ya | Ya | - |
| Dashboard publik | - | - | - | - | - | Ya |
| Pendaftaran publik | - | - | - | - | - | Ya |
| Webhook Bank Jatim | - | - | - | - | - | Sistem bank (harus signature) |
| API mobile | - | - | - | - | - | App (token/auth endpoint) |

> "Terbatas" berarti perlu verifikasi per-method saat refactor; jangan asumsikan aman.

## Gap saat ini

- Tidak ada RBAC terpusat penuh (policy/permission matrix di code); baru ada filter `role:<list>` sederhana untuk sebagian route.
- Role numeric "magic number" tersebar di controller/view.
- Tidak semua route sensitif punya cek role eksplisit.
- Naming role di UI dan di dokumen lama tidak konsisten.

## Target normalisasi refactor

1. Definisikan konstanta/enum role tunggal (mis. `UserRole::SUPERADMIN`).
2. Buat matriks permission per modul (view/create/update/delete/approve/export).
3. Terapkan filter/policy terpusat (`RoleFilter` / policy service). Filter dasar sudah ada di `app/Filters/RoleFilter.php` (argumen `role:0,1,2,3`).
4. Audit semua route admin/kendala/maintenance/import.
5. Tambah test akses (allow/deny) untuk endpoint kritikal.
6. Migrasi data role hanya jika diperlukan; utamakan mapping backward-compatible.

## Checklist audit akses

- [x] Route mutasi kendala backoffice butuh auth (`authGuard`).
- [x] Route approval/reject/kelola kendala butuh role 0-3 (`role:0,1,2,3`).
- [ ] Semua route mutasi data lain butuh auth + role.
- [ ] Endpoint webhook tidak pakai session user, tapi pakai verifikasi signature.
- [ ] Endpoint publik tidak mengekspos data pribadi berlebih.
- [ ] Upload/download dokumen privat tidak bisa diakses langsung tanpa otorisasi.
