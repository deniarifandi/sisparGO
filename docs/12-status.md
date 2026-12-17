# 12 — Status Proyek (ringkas, untuk sesi baru)

> Perbarui berkas ini di akhir sesi bila status berubah (test, fitur aktif,
> pekerjaan terbuka). Jangan menulis detail panjang di sini; tautkan dokumen.

Diperbarui: 2026-12-17

## Kondisi

| Aspek | Nilai |
| --- | --- |
| Instansi | Dishub **Kota Bogor** (nama legacy `dishub2026` / SISPARMA) |
| Stack | CodeIgniter 4.6.2, PHP 8.1+ (CI memakai 8.2) |
| Database | MySQL; skema dari dump server (baseline migrasi sudah dilakukan) |
| Test | 152 test / 484 assertion, `composer test` hijau |
| CI | lint + `docs:check` + PHPUnit (`.github/workflows/ci.yml`) |
| Aplikasi Android | SISPARGO `2.0.0+18` (`com.dishubkotabogor.sispargo`); lihat [13-mobile-app.md](13-mobile-app.md) |

## Fitur yang sengaja nonaktif

| Fitur | Saklar | Perilaku |
| --- | --- | --- |
| Import CSV/foto | `feature.import = false` | semua route `import*` → 404 |
| Bank Jatim (VA/SNAP) | `bankJatim.enabled = false` | webhook → 503, kredensial kosong |

## Keamanan yang sudah berlaku

- `RoleFilter`: tulis operasional `role:0,1,2,3`, kelola user `role:0,1,2`,
  perubahan potensi `role:0,1,2`, admin pendaftaran `role:0,1,2,3`,
  login-attempts & maintenance `role:0`; baca backoffice `authGuard` (0–4).
  Semua role dapat mengubah profilnya sendiri (`Home::canManageUser`).
- `authToken` per-user di `api_tokens` + cek kepemilikan ID/VA; token legacy
  bersama sudah dihapus.
- Webhook bank: validasi payload sebelum signature; tidak ada mode "skip".
- Password awal akun baru acak (`must_change_password`).
- Upload: `public/uploads/.htaccess` menolak eksekusi skrip; nama berkas memakai
  ekstensi dari MIME (`UploadService::safeName()`), bukan ekstensi kiriman klien.
- Log: body transaksi dan `X-SIGNATURE` tidak dicatat mentah; pembersihan log
  lama manual lewat `php spark logs:prune` (penjadwalan belum dikonfigurasi).
- Kode password legacy hardcoded `jukirmalang` dihapus; endpoint maintenance
  `hash-legacy-passwords` dihapus. **Data akun lama masih berisi hash yang
  cocok dengan `jukirmalang` (497/498 akun lokal) dan wajib dirotasi**; lihat
  [07-security.md](07-security.md).
- URL server lama `sisparma.malangkota.go.id` dihapus dari import/sync dan menu.

## Pekerjaan terbuka (prioritas)

1. Pasang contoh [deploy/nginx-uploads.conf](../deploy/nginx-uploads.conf) di
   server bila memakai nginx; pertimbangkan memindahkan `public/uploads/`
   keluar web root.
2. Batasi permission `writable/` agar hanya user proses PHP yang dapat menulis
   (contoh perintah di [08-operations](08-operations.md)). Penjadwalan
   `logs:prune` ditunda.
3. Dokumen legal `privacy` di tabel `legal_documents` sudah diselaraskan
   dengan halaman `/privacypolicy` (migrasi `2026-12-17-000001`); tambahkan
   nomor Perda resmi saat tersedia.
4. Rotasi password legacy `jukirmalang` di database produksi dan paksa
   `must_change_password = 1` untuk akun terdampak; lihat prosedur di
   [08-operations.md](08-operations.md).

Kontrak API Android: [06-api.md](06-api.md) dan [openapi.yaml](openapi.yaml).

## Jangan diulang tanpa alasan

- Jangan menjalankan ulang migrasi data `000009`, `000013`, `000014`.
- Jangan aktifkan bank tanpa kredensial dan kontrak bank yang siap.
- Jangan menghapus `docs/` atau `tests/` dari Git.

Rincian: [10-suggestions.md](10-suggestions.md) · keputusan:
[99-decisions.md](99-decisions.md) · alur kerja: [11-ai-workflow.md](11-ai-workflow.md).
