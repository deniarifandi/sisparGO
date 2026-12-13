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
- Beberapa endpoint sensitif perlu dicek ulang apakah sudah dibatasi role dengan benar (mis. kendala).
- 2026-12-13: endpoint kendala backoffice/admin sudah di belakang `authGuard`, tetapi **role check approval belum diterapkan** (baru login). Endpoint app jukir masih publik tanpa token.

## Matriks akses (ringkas, as-is)

| Area | Superadmin (0) | Supervisor (1) | Admin Utama (2) | Admin (3) | Pengawas (4) | Publik/Integrasi |
|---|---:|---:|---:|---:|---:|---:|
| Login backoffice | Ya | Ya | Ya | Ya | Ya | - |
| Kelola user | Ya | Terbatas | Terbatas | Tidak | Tidak | - |
| Reset login attempts | Ya | Tidak | Tidak | Tidak | Tidak | - |
| Master data parkir/anggota/VA | Ya | Ya | Ya | Ya (sebagian) | Terbatas | - |
| Potensi/transaksi/tiket | Ya | Ya | Ya | Ya | Lihat/terbatas | - |
| Verifikasi pendaftaran | Ya | Ya | Ya | Ya | Terbatas | - |
| Command center/dashboard internal | Ya | Ya | Ya | Ya | Ya | - |
| Dashboard publik | - | - | - | - | - | Ya |
| Pendaftaran publik | - | - | - | - | - | Ya |
| Webhook Bank Jatim | - | - | - | - | - | Sistem bank (harus signature) |
| API mobile | - | - | - | - | - | App (token/auth endpoint) |

> "Terbatas" berarti perlu verifikasi per-method saat refactor; jangan asumsikan aman.

## Gap saat ini

- Tidak ada RBAC terpusat (policy/permission matrix di code).
- Role numeric "magic number" tersebar di controller/view.
- Tidak semua route sensitif punya cek role eksplisit.
- Naming role di UI dan di dokumen lama tidak konsisten.

## Target normalisasi refactor

1. Definisikan konstanta/enum role tunggal (mis. `UserRole::SUPERADMIN`).
2. Buat matriks permission per modul (view/create/update/delete/approve/export).
3. Terapkan filter/policy terpusat (`RoleFilter` / policy service).
4. Audit semua route admin/kendala/maintenance/import.
5. Tambah test akses (allow/deny) untuk endpoint kritikal.
6. Migrasi data role hanya jika diperlukan; utamakan mapping backward-compatible.

## Checklist audit akses

- [ ] Semua route mutasi data butuh auth.
- [ ] Route approval/reject/delete butuh role sesuai.
- [ ] Endpoint webhook tidak pakai session user, tapi pakai verifikasi signature.
- [ ] Endpoint publik tidak mengekspos data pribadi berlebih.
- [ ] Upload/download dokumen privat tidak bisa diakses langsung tanpa otorisasi.
