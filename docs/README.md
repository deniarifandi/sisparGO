# Dokumentasi sisparGO

Indeks dokumentasi proyek. Dokumentasi ini disusun untuk mendukung **refactor bertahap** tanpa mengubah perilaku bisnis secara tidak sengaja.

## Mulai dari sini

| Dokumen | Isi | Status |
|---|---|---|
| [SETUP.md](SETUP.md) | Setup lokal, env, migrasi, menjalankan app, troubleshooting | Operasional (aktif) |
| [ARSITEKTUR_SISTEM.md](ARSITEKTUR_SISTEM.md) | Peta modul, alur bisnis, struktur kode, dependensi runtime | Operasional (aktif) |
| [DATABASE.md](DATABASE.md) | Ringkasan skema, migrasi, catatan inkonsistensi, aturan perubahan DB | Operasional (aktif) |
| [API.md](API.md) | Endpoint web/API/webhook penting, kontrak ringkas, catatan auth | Operasional (aktif) |
| [ROLE_DAN_AKSES.md](ROLE_DAN_AKSES.md) | Role aktual, matriks akses, gap, target normalisasi | Operasional (aktif) |
| [SECURITY.md](SECURITY.md) | Temuan risiko, prioritas hardening, checklist refactor | Operasional (aktif) |
| [TESTING.md](TESTING.md) | Perintah test, struktur suite, cakupan, dan gap | Operasional (aktif) |
| [REFACTOR_PLAN.md](REFACTOR_PLAN.md) | Baseline, prinsip, fase kerja, definition of done | Operasional (aktif) |

## Baseline refactor

| Dokumen | Isi | Status |
|---|---|---|
| [BASELINE_CONTRACTS.md](BASELINE_CONTRACTS.md) | Kontrak endpoint kritikal (webhook/API/kendala) + risiko kompatibilitas | Baseline (verifikasi kode 2026-12-13) |
| [BASELINE_SMOKE_TEST.md](BASELINE_SMOKE_TEST.md) | Checklist smoke test baseline dan template fixture tersanitasi | Baseline (template + sebagian hasil) |

## Dokumen audit legacy (referensi historis)

Dokumen `01`-`24` adalah hasil reverse-engineering/audit codebase existing dan blueprint recreate. **Jangan diperlakukan otomatis sebagai perilaku runtime saat ini** kecuali sudah diverifikasi ke kode/DB.

> Catatan: dokumen ini adalah snapshot audit. Untuk perilaku aktual, cek kode (`app/Config/Routes.php`, controller, filter) dan [ROLE_DAN_AKSES.md](ROLE_DAN_AKSES.md).

- [01_PROJECT_OVERVIEW.md](01_PROJECT_OVERVIEW.md)
- [02_TECH_STACK.md](02_TECH_STACK.md)
- [03_DIRECTORY_STRUCTURE.md](03_DIRECTORY_STRUCTURE.md)
- [04_FEATURE_INVENTORY.md](04_FEATURE_INVENTORY.md)
- [05_DATABASE_CURRENT.md](05_DATABASE_CURRENT.md)
- [06_DATABASE_PROBLEMS.md](06_DATABASE_PROBLEMS.md)
- [07_DATABASE_PROPOSED.md](07_DATABASE_PROPOSED.md)
- [08_DATABASE_MAPPING.md](08_DATABASE_MAPPING.md)
- [09_ERD.md](09_ERD.md)
- [10_ROUTES.md](10_ROUTES.md)
- [11_CONTROLLERS.md](11_CONTROLLERS.md)
- [14_BUSINESS_LOGIC.md](14_BUSINESS_LOGIC.md)
- [16_SECURITY_AUDIT.md](16_SECURITY_AUDIT.md)
- [18_TECHNICAL_DEBT.md](18_TECHNICAL_DEBT.md)
- [20_PROPOSED_ARCHITECTURE.md](20_PROPOSED_ARCHITECTURE.md)
- [22_RECREATE_ROADMAP.md](22_RECREATE_ROADMAP.md)
- [24_OPEN_QUESTIONS.md](24_OPEN_QUESTIONS.md)

## Dokumen API spesifik

- [api-potensi-realisasi.md](api-potensi-realisasi.md) — endpoint potensi vs realisasi per VA.
- [pendaftaran-anggota-api.md](pendaftaran-anggota-api.md) — pengajuan pendaftaran anggota publik, revisi, persetujuan.

## Aturan dokumentasi saat refactor

- Update dokumen saat perilaku/kontrak berubah; jangan biarkan README/docs drift.
- Tandai asumsi dengan jelas: `CONFIRMED` (cek kode/DB), `ASSUMPTION`, `NEEDS CLARIFICATION`.
- Untuk perubahan schema, sertakan migrasi + dampak data + rollback note.
- Untuk endpoint yang dipakai mobile/webhook, catat kompatibilitas backward.
