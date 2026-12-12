# 16. SECURITY AUDIT & HARDENING BLUEPRINT

> **Status dokumen**: Audit snapshot + rekomendasi hardening. Diverifikasi sebagian terhadap kode pada 2026-12-13 (baseline refactor). Jangan anggap semua temuan masih identik tanpa cek kode/konfigurasi terbaru.

Hasil audit keamanan (*Vulnerability Assessment*) pada sistem existing beserta panduan hardening.

---

## 16.1 Temuan Kerentanan Keamanan (Existing Vulnerabilities)

### 1. Hardcoded Bank API Credentials (`SEVERITY: CRITICAL`)
- **Lokasi**: `app/Libraries/Jatim.php` (audit awal)
- **Temuan**: Ditemukan credential Bank Jatim hardcoded di source code (nilai telah di-*redact* dari dokumen ini).
  ```php
  $this->clientID = "<REDACTED>";
  $this->clientSecret = "<REDACTED>";
  $this->partnerID = "<REDACTED>";
  ```
- **Skenario Serangan**: Jika source code bocor atau terekspos, kredensial dapat disalahgunakan untuk membuat Virtual Account palsu atau melakukan inquiry data perbankan.
- **Status verifikasi (2026-12-13)**: **PERLU RE-AUDIT** pada kode terbaru. Pastikan tidak ada secret aktif tersisa di repo/history kerja.
- **Rekomendasi**: Simpan seluruh kredensial di `.env`/secret manager, jangan commit secret, dan rotasi credential yang pernah terekspos.

---

### 2. Webhook Signature Verification Belum Enforced (`SEVERITY: HIGH`)
- **Lokasi**: `app/Controllers/Sisparma.php::va_notify`
- **Temuan awal**: Endpoint webhook `POST /api/v1.0/transfer-va/va-notify` menerima payload JSON tanpa verifikasi signature.
- **Status verifikasi (2026-12-13)**: **SEBAGIAN DIMITIGASI, BELUM ENFORCED**. Kode sudah membaca header SNAP (`X-SIGNATURE`, `X-TIMESTAMP`, dll.) dan melakukan verifikasi HMAC-SHA512 (`verifyBankSignature`), tetapi masih mode transisi: jika `bankJatim.webhookSecret` kosong maka `SIGNATURE_CHECK=SKIPPED` dan request tetap diproses.
- **Temuan tambahan baseline (2026-12-13)**: payload dengan field wajib hadir tapi nilai invalid (mis. `transactionDate` tidak valid) sebelumnya dapat diproses sebagai sukses; ada patch lokal belum commit untuk menolak payload invalid sebelum penyimpanan.
- **Skenario Serangan**: Request palsu dapat memalsukan status pembayaran jika secret tidak di-set/enforced.
- **Rekomendasi**: Enforce signature di production setelah secret + sample request valid tersedia; validasi nilai payload (tanggal/amount/VA/coreReferenceNo); batasi logging data sensitif; pertahankan idempotency `coreReferenceNo`.

---

### 3. Insecure Direct Object Reference (IDOR) & Endpoint Kendala Terbuka (`SEVERITY: HIGH`)
- **Lokasi**: `app/Config/Routes.php` (Grup rute `/kendala`)
- **Temuan**: Rute `POST /kendala/approve`, `POST /kendala/reject`, dan `POST /kendala/updatePotongan` berada di luar proteksi middleware `authGuard`.
- **Skenario Serangan**: Pengguna anonim tanpa login dapat mengirimkan POST request untuk menyetujui pengajuan kendala atau mengubah potongan tagihan.
- **Rekomendasi Recreate**: Semua endpoint administratif wajib berada di dalam grup middleware `authGuard` dengan pengecekan peran (RBAC).

---

### 4. Direct SQL Query / Raw Concatenation (`SEVERITY: MEDIUM`)
- **Lokasi**: Beberapa method di `Home.php` dan `Potensi.php`.
- **Temuan**: Masih ditemukan query langsung menggunakan `query("SELECT ... WHERE date = '" . $date . "'")`.
- **Rekomendasi Recreate**: Gunakan Prepared Statements atau Model Query Builder dengan parameter binding penuh.

---

### 5. File Upload Path Traversal & Unvalidated Mime Type (`SEVERITY: MEDIUM`)
- **Lokasi**: `KtaUploadController.php`
- **Temuan**: Validasi ekstensi file pada beberapa helper hanya mengecek string ekstensi akhir tanpa validasi MIME type sebenarnya (`finfo`) dan file disimpan dengan nama yang mudah ditebak.
- **Rekomendasi Recreate**: Simpan file upload di luar public directory yang tidak dapat dieksekusi langsung (non-executable storage), gunakan nama acak (UUID/hash), dan validasi ekstensi serta MIME type secara ketat (hanya izinkan `image/jpeg`, `image/png`, `application/pdf`).

---

## 16.2 Security Hardening Checklist untuk Proyek Baru

- [ ] Simpan seluruh API keys, Secret keys, dan DB credentials di `.env`.
- [ ] Implementasikan CSRF Protection pada seluruh form POST web backoffice (`csrf_field()`).
- [ ] Terapkan SNAP BI Signature Validation Middleware pada webhook perbankan.
- [ ] Hash password pengguna menggunakan `password_hash($password, PASSWORD_BCRYPT, ['cost' => 12])`.
- [ ] Terapkan Rate Limiting / Throttler pada endpoint login (`/login`) dan portal registrasi publik untuk mencegah brute force dan spam.
- [ ] Sanitasi seluruh output teks HTML menggunakan escaping engine (`esc()`) untuk mencegah Cross-Site Scripting (XSS).
