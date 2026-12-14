# 12 — Status Proyek (ringkas, untuk sesi baru)

> Perbarui berkas ini di akhir sesi bila status berubah (test, fitur aktif,
> pekerjaan terbuka). Jangan menulis detail panjang di sini; tautkan dokumen.

Diperbarui: 2026-12-14

## Kondisi

| Aspek | Nilai |
| --- | --- |
| Instansi | Dishub **Kota Bogor** (nama legacy `dishub2026` / SISPARMA) |
| Stack | CodeIgniter 4.6.2, PHP 8.1+ (CI memakai 8.2) |
| Database | MySQL; skema dari dump server (baseline migrasi sudah dilakukan) |
| Test | 129 test / 392 assertion, `composer test` hijau |
| CI | lint + `docs:check` + PHPUnit (`.github/workflows/ci.yml`) |

## Fitur yang sengaja nonaktif

| Fitur | Saklar | Perilaku |
| --- | --- | --- |
| Import CSV/foto | `feature.import = false` | semua route `import*` → 404 |
| Bank Jatim (VA/SNAP) | `bankJatim.enabled = false` | webhook → 503, kredensial kosong |

## Keamanan yang sudah berlaku

- `RoleFilter`: tulis operasional `role:0,1,2,3`, kelola user `role:0,1,2`,
  maintenance `role:0`; baca backoffice `authGuard` (0–4).
- `authToken` per-user di `api_tokens` + cek kepemilikan ID/VA; token legacy
  bersama sudah dihapus.
- Webhook bank: validasi payload sebelum signature; tidak ada mode "skip".
- Password awal akun baru acak (`must_change_password`).

## Pekerjaan terbuka (prioritas)

1. Kunci `public/uploads/` (deny eksekusi PHP, validasi MIME terpusat).
2. Batasi retensi/permission `writable/logs/` (log webhook berisi transaksi).
3. Hapus `jukirmalang` dari kode migrasi setelah semua akun legacy termigrasi.
4. Pindahkan sisa cek role inline ke `role:`.
5. Test kontrak bentuk respons `/api/*` + OpenAPI untuk Android. Sebagian
   sudah ada (`ApiContractTest`, 8 endpoint); OpenAPI dan endpoint lain belum.
6. Ganti URL integrasi `sisparma.malangkota.go.id` sebelum import/bank dipakai.
7. Data legal documents sudah Bogor; tambahkan nomor Perda resmi saat tersedia.

## Jangan diulang tanpa alasan

- Jangan menjalankan ulang migrasi data `000009`, `000013`, `000014`.
- Jangan aktifkan import/bank tanpa mengganti endpoint & kredensial.
- Jangan menghapus `docs/` atau `tests/` dari Git.

Rincian: [10-suggestions.md](10-suggestions.md) · keputusan:
[99-decisions.md](99-decisions.md) · alur kerja: [11-ai-workflow.md](11-ai-workflow.md).
