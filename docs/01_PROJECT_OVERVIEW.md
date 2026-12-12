# 01. PROJECT OVERVIEW

## 1.1 Executive Summary
**dishub2026** (berbasis evolusi dari *SISPARMA* - Sistem Informasi Pengelolaan Parkir Malang) adalah sistem informasi operasional dan tata kelola retribusi parkir daerah di lingkungan Dinas Perhubungan Kota Malang. 

Sistem ini dirancang untuk mendigitalkan seluruh siklus pengelolaan retribusi parkir tepi jalan umum (TJU) dan tempat khusus parkir (TKP):
1. **Registrasi & Verifikasi Jukir**: Pendaftaran mandiri juru parkir (jukir) dan koordinator parkir beserta verifikasi dokumen (KTP, KK, Surat Tugas/Penunjukan, Foto Lokasi).
2. **Master Data & Wilayah**: Pengelolaan titik parkir (titpar), pembagian zona/rayon/kelurahan/kecamatan, dan penugasan shift kerja.
3. **Integrasi Perbankan (Bank Jatim SNAP VA)**: Penerbitan Virtual Account (VA) 16 digit terstandarisasi SNAP Bank Indonesia / Bank Jatim, inquiry tagihan real-time, dan webhook notification penerimaan setoran non-tunai.
4. **Potensi & Target Retribusi**: Penetapan potensi setoran harian (Seninâ€“Minggu) per titik parkir dan komparasi realisasi setoran vs target harian/bulanan/tahunan.
5. **Karcis/Tiket & Kendala Operasional**: Distribusi karcis retribusi fisik bertingkat nomor seri, serta pengajuan dispensasi/kendala tidak setor jukir dengan verifikasi foto bukti lapangan.
6. **Executive Dashboard & Command Center**: Pemantauan real-time pendapatan daerah, peta sebaran titik parkir (GIS Leaflet), dan notifikasi WhatsApp Gateway ke koordinator parkir.

---

## 1.2 Business Context & Actors

| Actor / Peran | Deskripsi Tanggung Jawab |
| :--- | :--- |
| **Superadmin (Role 0)** | Mengelola akun user, konfigurasi sistem, audit menyeluruh, reset pembatasan login. |
| **Supervisor (Role 1)** | Supervisi operasional backoffice (label UI aktual; tanggung jawab final perlu konfirmasi). |
| **Admin Utama (Role 2)** | Mengelola user level bawah dan administrasi operasional. |
| **Admin (Role 3)** | Verifikasi pendaftaran jukir, penugasan koordinator/anggota ke titik parkir, approval kendala, potensi/transaksi/tiket. |
| **Pengawas (Role 4)** | Akses pengawasan/monitoring laporan dan command center. |

> Catatan: pemetaan role 0-4 di atas **CONFIRMED dari kode** (`Home.php` / view user). Dokumen audit lama menyebut model 0-3; gunakan [ROLE_DAN_AKSES.md](ROLE_DAN_AKSES.md) sebagai acuan refactor.
| **Koordinator Jukir (Public/Client)** | Pemegang rekening Virtual Account (VA), mengelola anggota jukir di bawahnya, menerima konfirmasi setoran via WhatsApp, dan mengajukan kendala setoran. |
| **Anggota Jukir (Client/Mobile)** | Petugas operasional di titik parkir yang bertugas memungut retribusi dan menjalankan shift kerja. |
| **Bank Jatim Core System (External System)** | Sistem perbankan yang mengirim inquiry tagihan dan webhook callback saat jukir melakukan transfer/setor ke VA. |

---

## 1.3 Key Business Workflows

### 1. Workflow Pendaftaran Jukir & Titik Parkir (KTA/Perijinan)
```
[Calon Koordinator / Jukir]
         â”‚ (Mengisi Form Pendaftaran Publik + Upload KTP, KK, Denah)
         â–¼
[Tabel: register & register_titpar & register_anggota]
         â”‚
         â–¼
[Admin Review & Verifikasi Lapangan]
         â”œâ”€â–º [Revisi / Tambah Catatan] â”€â”€â–º Notifikasi ke Jukir
         â”œâ”€â–º [Tolak / Reject]
         â””â”€â–º [Approve / Setujui]
                 â”‚
                 â”œâ”€â”€â–º Generate Surat Persetujuan & Surat Penunjukan
                 â”œâ”€â”€â–º Migrasi data ke `dishub_anggota` & `dishub_titpar`
                 â””â”€â”€â–º Create Virtual Account Bank Jatim (via API SNAP)
```

### 2. Workflow Setoran Retribusi & Webhook Bank Jatim
```
[Jukir / Koordinator Setor ke VA Bank Jatim]
         â”‚
         â–¼
[Bank Jatim Core Gateway]
         â”‚
         â”œâ”€â”€â–º (Optional Inquiry) GET /api/v1.0/transfer-va/inquiry
         â”‚
         â””â”€â”€â–º (Payment Callback) POST /api/v1.0/transfer-va/va-notify
                      â”‚
                      â–¼
             [Controller: Sisparma::va_notify]
                      â”‚
                      â”œâ”€â”€â–º Cek Duplikasi `coreReferenceNo`
                      â”œâ”€â”€â–º Simpan ke tabel `transaksi` (jika baru)
                      â”œâ”€â”€â–º Simpan ke `dump_transaksi` (jika duplikat)
                      â””â”€â”€â–º Trigger WhatsApp Gateway (Notifikasi Sukses ke Jukir)
```

### 3. Workflow Potensi & Monitoring Realisasi
```
[Admin / Tim Menetapkan Potensi Harian (Senin - Minggu)]
         â”‚
         â–¼
[Tabel: potensi (dihubungkan dengan VA)]
         â”‚
         â–¼
[Engine Rekonsiliasi & Tagihan]
         â”‚
         â”œâ”€â”€â–º Target Harian = Potensi hari berjalan
         â”œâ”€â”€â–º Target Bulanan = Sum(Potensi harian * frekuensi hari dalam bulan)
         â”œâ”€â”€â–º Realisasi = Sum(transaksi_nominal pada periode terkait)
         â””â”€â”€â–º Deviasi / Kurang Setor = Target - Realisasi - Potongan Kendala
```

---

## 1.4 Primary Reconstruction Goals
1. **Pemisahan Arsitektur yang Jelas**: Memisahkan antarmuka Web Backoffice, Portal Registrasi Publik, Mobile API, dan Webhook Perbankan.
2. **Normalisasi Database Relasional Penuh**: Menghilangkan ketergantungan relasi berbasis string `va` tanpa foreign key, membersihkan kolom legacy, dan menyatukan tabel register dengan master table.
3. **Standarisasi Security & Webhook Handling**: Mengamankan endpoint Bank Jatim dengan verifikasi Signature Asymmetric (SHA256withRSA) / Symmetric (HMAC SHA512), memindahkan API credentials ke `.env`, dan mengimplementasikan RBAC (Role-Based Access Control) yang granular.
4. **Eliminasi Redundansi & Dead Code**: Menghapus duplikasi controller (`Titpar` vs `TitparController`, `Sisparma - Copy.php`, dll.) serta mengonsolidasi query raw ke layer Service yang teruji.
