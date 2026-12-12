# Database

Ringkasan skema database untuk kebutuhan operasional/refactor. Sumber detail legacy: [05_DATABASE_CURRENT.md](05_DATABASE_CURRENT.md), [06_DATABASE_PROBLEMS.md](06_DATABASE_PROBLEMS.md), [07_DATABASE_PROPOSED.md](07_DATABASE_PROPOSED.md), [08_DATABASE_MAPPING.md](08_DATABASE_MAPPING.md), [09_ERD.md](09_ERD.md).

## Koneksi

- Driver: MySQLi
- DB default: `dishub2026`
- Konfigurasi: `.env` (`database.default.*`) dan `app/Config/Database.php`

## Tabel domain utama (as-is)

| Domain | Tabel | Fungsi |
|---|---|---|
| User/admin | `users` | Akun backoffice, role |
| Auth support | `auth_remember_tokens`, `auth_login_attempts` | remember-me, throttle login (berdasarkan kode/migrasi) |
| Master jukir | `dishub_anggota` | Data jukir/koordinator |
| Master titik parkir | `dishub_titpar` | Lokasi/titik parkir |
| Penugasan | `dishub_titpargrup` | Relasi jukir-titik + shift/role penugasan |
| VA | `va_owner` | Nomor VA, pemilik, metadata |
| Potensi | `potensi` | Target harian/mingguan/bulanan/tahunan |
| Transaksi | `transaksi` | Setoran VA sukses/tercatat |
| Duplikat/log VA | `dump_transaksi`, `dump_inquiry` | Duplikat callback / raw inquiry |
| Kendala | `kendala` | Dispensasi/pengajuan kendala + approval |
| Karcis | `tiket` | Distribusi karcis fisik |
| Wilayah | `kelurahan` | Kecamatan/kelurahan |
| Jenis retribusi | `retritype` | TJU/TKP/dll |
| Pendaftaran legacy | `register`, `register_anggota`, `register_titpar` | Alur pendaftaran lama/KTA |
| Pendaftaran baru | `pengajuan_pendaftaran_anggota` (+ riwayat terkait migrasi) | Pengajuan pendaftaran anggota via API/admin |
| Komunikasi | `chat_rooms`, `chat_messages`, `whatsapp` | Chat internal/log WA |
| API/device | `api_tokens`, tabel device push token | Auth/token device |
| Legal | `legal_documents` | Dokumen kebijakan/syarat |
| Lain | `kta_perpanjangan` | Perpanjangan KTA (ada file SQL/migrasi terkait) |

> Jumlah baris/volume historis ada di [05_DATABASE_CURRENT.md](05_DATABASE_CURRENT.md) (snapshot audit; bisa berubah).

## Migrations

Migrations ada di `app/Database/Migrations/` (2026-09 s.d. 2026-10). Cakup antara lain:
- auth remember token
- potensi riwayat
- field kendaraan/surat penunjukan pada titik parkir
- pengajuan pendaftaran anggota + review/audit/history/link account
- hash legacy default password
- legal documents + adaptasi
- device push tokens
- retritype dikelola dishub
- role admin utama

Jalankan:
```bash
php spark migrate
php spark migrate:status
```

## Catatan penting / inkonsistensi diketahui

1. **`koor_id` pada `dishub_anggota`**: audit `05_DATABASE_CURRENT.md` mencatat ketidakkonsistenan (catatan koreksi menyebut kolom tidak ada, tabel di dokumen lama sempat mencantumkan). Sebelum refactor skema/query, verifikasi ke DB aktual.
2. **Relasi VA/anggota/titpar**: sebagian relasi historis memakai string/konvensi longgar; jangan asumsikan FK aktif semua.
3. **Duplikasi model pendaftaran**: ada tabel `register*` legacy dan `pengajuan_pendaftaran_anggota` yang lebih baru.
4. **Status/role sebagai magic number/string**: perlu normalisasi bertahap dengan mapping kompatibel.
5. **Idempotency webhook**: transaksi mengandalkan pengecekan `coreReferenceNo` (pastikan indeks/constraint saat refactor).

## Aturan perubahan schema (refactor)

- Semua perubahan schema lewat migration CI4.
- Jangan rename/drop kolom yang masih dipakai tanpa fase kompatibilitas.
- Untuk data besar (`transaksi`, `dishub_anggota`, `dishub_titpargrup`): uji migration di copy data produksi tersanitasi.
- Tambahkan indeks berdasarkan query nyata (VA, tanggal transaksi, coreReferenceNo, NIK, status).
- Dokumentasikan dampak backward compatibility (API/mobile/webhook/laporan).

## Verifikasi cepat

```sql
SHOW TABLES;
DESCRIBE users;
DESCRIBE dishub_anggota;
DESCRIBE dishub_titpar;
DESCRIBE transaksi;
```

Untuk audit mendalam gunakan dokumen `05`-`09`.
