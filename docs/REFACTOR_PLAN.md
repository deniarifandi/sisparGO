# Rencana Refactor

Dokumen kerja untuk refactor `sisparGO` secara bertahap. Tujuan: meningkatkan keamanan, keterbacaan, dan kemudahan perubahan **tanpa merusak perilaku bisnis**.

## Baseline (kondisi saat ini)

- Monolit CI4, business logic banyak di controller.
- Duplikasi controller/file legacy (`Titpar*`, `Anggota*`, `*-Copy.php`, method trial).
- Dokumentasi sebelumnya kuat di audit (`docs/01-24`) tapi README operasional tidak ada (sudah diperbaiki).
- Area berisiko tinggi: webhook Bank Jatim, auth/RBAC, endpoint kendala, upload, secret management.
- Ada endpoint mobile/API dan webhook yang perlu backward compatibility.

## Prinsip refactor

1. **Jangan ubah perilaku bisnis tanpa test/konfirmasi**.
2. **Kecil-kecil, bisa diverifikasi** (PR/commit kecil per domain).
3. **Compat dulu**: pertahankan route/payload existing; tambah adapter bila perlu.
4. **Amankan dulu boundary**: auth, secret, webhook, upload.
5. **Tambah test karakterisasi** sebelum memindah logic kompleks (potensi/realisasi/webhook/approval).
6. **Hapus dead code hanya setelah terbukti tidak dipakai** (cek route, view, cron, mobile).

## Fase kerja

### Fase 0 — Baseline & guardrails (mulai sekarang)
- [x] Inventaris dokumentasi dan struktur proyek.
- [x] README + docs operasional.
- [x] Freeze kontrak endpoint kritikal (webhook, mobile, pendaftaran) — lihat `BASELINE_CONTRACTS.md`.
- [ ] Daftar route -> controller -> view/consumer.
- [x] Tambah smoke test/manual checklist untuk alur utama.
- [x] Endpoint kritikal terdokumentasi (`BASELINE_CONTRACTS.md`).
- [x] Suite test otomatis dasar (`composer test`): validasi webhook, akses kendala, guard API potensi-realisasi (`docs/TESTING.md`).
- [x] Fixture DB SQLite tersanitasi + characterization test DB-backed: webhook happy/duplikat, potensi/realisasi, pendaftaran, aksi kendala (`docs/TESTING.md`).

**DoD**: tim bisa setup lokal dari docs; endpoint kritikal terdokumentasi.

### Fase 1 — Keamanan & konfigurasi
- [ ] Audit hardcoded secret; pastikan semua dari `.env`.
- [~] Review proteksi route kendala/admin/import/maintenance. Kendala backoffice selesai (`authGuard` + `role:0,1,2,3`); route admin lain masih perlu audit.
- [ ] Hardening webhook VA (signature, replay, idempotency, audit log).
- [ ] Hardening upload dokumen/foto.
- [ ] Review CSRF pada semua form mutasi.

**DoD**: tidak ada secret di repo; route sensitif terlindungi; webhook punya validasi.

### Fase 2 — Struktur kode
- [ ] Pilih controller kanonik per domain (Titpar/Anggota/Register).
- [ ] Pindahkan query/logic ke Service/Repository bertahap.
- [ ] Standarisasi response API error/success.
- [ ] Konsolidasikan helper duplikat.
- [ ] Bersihkan file backup/dead code yang sudah tidak direferensikan.

**DoD**: satu domain = satu jalur kode jelas; controller tipis.

### Fase 3 — Domain kritikal
Prioritas domain:
1. Webhook VA + transaksi (idempotent, aman).
2. Potensi/realisasi (perhitungan konsisten, teruji).
3. Pendaftaran/approval KTA (state machine jelas).
4. Kendala/dispensasi (approval & dampak potongan).

**DoD**: ada test karakterisasi + unit/service test untuk kalkulasi.

### Fase 4 — Database & performa
- [ ] Verifikasi inkonsistensi skema (`koor_id`, tipe kolom, FK logis).
- [ ] Tambah indeks untuk query utama.
- [ ] Rencanakan normalisasi bertahap (tanpa big bang).
- [ ] Strategi arsip tabel log besar (`transaksi`, `dump_*`, chat).

**DoD**: migration aman, query utama punya indeks, rencana rollback.

### Fase 5 — UX/ops
- [ ] Konsistensi label role/status.
- [ ] Error message aman dan jelas.
- [ ] Observability (log, health checks sederhana, audit trail admin).

## Backlog teknis awal (terbukti dari audit)

- [ ] `app/Controllers/Titpar.php` vs `TitparController.php` — konsolidasi.
- [ ] `app/Controllers/Anggota.php` vs `AnggotaController.php` — konsolidasi.
- [ ] File backup `*-Copy.php` / view backup — hapus setelah cek referensi.
- [ ] Method eksperimen `datatagihan*`/varian lama — hapus setelah test.
- [ ] Role magic number 0-4 — sentralisasi konstanta/policy.
- [ ] Query SQL di controller — pindah ke service/model.
- [ ] Endpoint publik yang mengekspos data (`/anggota/public`) — review kebutuhan & minimasi field.

## Definition of Done per perubahan

- Kode lulus `composer test` (dan test baru bila ada).
- Tidak ada regresi route/payload kritikal.
- Ada update docs bila kontrak/perilaku berubah.
- Tidak ada secret/PII baru di log.
- Ada catatan migrasi/rollback untuk perubahan schema.

## Risiko

- **Regresi mobile app**: mitigasi dengan contract test & adapter.
- **Regresi perhitungan potensi**: mitigasi dengan fixture data nyata tersanitasi.
- **Webhook duplikat/gagal**: mitigasi idempotency + replay test.
- **Schema drift**: mitigasi verifikasi DB aktual sebelum migration destruktif.

## Pertanyaan yang perlu keputusan

Lihat [24_OPEN_QUESTIONS.md](24_OPEN_QUESTIONS.md) untuk item audit lama. Tambahan refactor:
- Endpoint `/anggota/public` masih dipakai konsumen mana?
- Route `/kendala/*` mana yang memang harus publik?
- Sumber kebenaran role final (0-4) dan label resminya?
- Apakah mobile app masih aktif dan butuh backward compat penuh?
