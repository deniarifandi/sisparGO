# Security Notes

Dokumen ini merangkum risiko keamanan yang relevan untuk refactor. Detail audit awal: [16_SECURITY_AUDIT.md](16_SECURITY_AUDIT.md).

## Prioritas (ringkas)

| Prioritas | Isu | Status saat ini | Arah perbaikan |
|---|---|---|---|
| P0 | Secret/kredensial di kode atau env tidak terkelola | Perlu audit menyeluruh | Pakai `.env`/secret manager, rotasi secret, hapus hardcode |
| P0 | Webhook Bank Jatim tanpa verifikasi signature kuat | Risiko tinggi | Validasi signature/timestamp/idempotency + logging aman |
| P0 | Route sensitif di luar proteksi auth/RBAC | Kendala backoffice sudah `authGuard` + role 0-3; endpoint app belum | Lanjutkan role check ke route admin lain + token app |
| P1 | Query raw/concatenation | Ada di beberapa area legacy | Query builder binding/prepared statement |
| P1 | Upload file validation/path exposure | Perlu hardening | MIME+size+ext whitelist, random name, private storage |
| P1 | Data pribadi di endpoint publik/log | Perlu review | Minimasi data, masking, audit log access |
| P2 | CSRF/rate limit konsistensi | Sebagian ada | Pastikan semua mutasi web terlindungi |

## Temuan yang sudah dikonfirmasi dari audit/kode

- **Kredensial Bank Jatim pernah hardcoded** di codebase legacy (lihat audit 16). Pastikan tidak ada sisa secret aktif di source.
- **Webhook VA**: `POST /api/v1.0/transfer-va/va-notify` dipetakan ke `Sisparma::va_notify` dan berada di grup API non-session. Harus diperlakukan sebagai endpoint publik dengan verifikasi kriptografis.
- **Kendala**: endpoint backoffice/admin (`kendalaindex`, `kendaladata`, `kendalaadmin`, `kendalaadminsave`, `kendala/approve`, `kendala/reject`, `kendala/updatePotongan`) sudah dipindah ke grup `authGuard` (2026-12-13). Mutasi/kelola (`kendalaadmin`, `kendalaadminsave`, `approve`, `reject`, `updatePotongan`) juga memakai filter `role:0,1,2,3`; role 4 (Pengawas) hanya bisa melihat. Endpoint app jukir (`kendala/getvalist`, `kendala/upload`, `kendala/getdata`, `kendala/history`) masih publik tanpa token dan perlu diamankan saat setup app selesai.
- **Login throttle** sudah ada (`login.maxAttempts`/`login.lockoutMinutes`, tabel attempts) — pertahankan saat refactor.

## Checklist hardening

### Auth & akses
- [x] Endpoint kendala backoffice memakai `authGuard` + filter role (`role:0,1,2,3`) untuk mutasi.
- [ ] Semua endpoint admin mutasi data lain memakai `authGuard` + role/permission.
- [ ] Session regenerate saat login; cookie secure/httponly/samesite sesuai deployment.
- [ ] Password hash modern (`password_hash`/`password_verify`); migrasi password legacy bertahap.

### Webhook Bank Jatim
- [ ] Validasi signature (sesuai mode SNAP yang dipakai: asymmetric/symmetric).
- [ ] Validasi timestamp/replay window.
- [ ] Idempotency key (`coreReferenceNo`/reference unik).
- [ ] Simpan audit log request (tanpa secret sensitif).
- [ ] Return code konsisten sesuai kontrak bank.

### Input/output
- [ ] Validasi semua input (server-side) termasuk API.
- [ ] Escape output HTML (`esc()`), hindari XSS.
- [ ] Hindari SQL string concatenation.
- [ ] Batasi ukuran payload/upload.

### Upload & file
- [ ] Whitelist MIME + ekstensi + ukuran.
- [ ] Simpan file privat di `writable/` bila tidak perlu publik.
- [ ] Nama file acak (UUID/random).
- [ ] Jangan izinkan eksekusi script di folder upload.

### Secret & konfigurasi
- [ ] Semua secret di `.env` / secret manager.
- [ ] `.env`, service account JSON, dump DB tidak ikut git.
- [ ] Rotasi credential yang pernah terekspos.
- [ ] Pisahkan credential sandbox/production.

### Observability
- [ ] Log error terstruktur, tanpa password/token/PII sensitif.
- [ ] Alert untuk webhook gagal/signature invalid/login brute force.

## Aturan saat refactor

- Jangan log payload mentah yang berisi token/signature/password/NIK/full document.
- Perubahan auth/webhook harus diuji dengan kasus sukses, gagal signature, replay, duplikat.
- Gunakan feature flag/compat mode bila mengubah kontrak endpoint existing.
