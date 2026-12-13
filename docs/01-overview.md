# 01 — Ringkasan Proyek

## Visi

Satu sistem untuk mengelola retribusi parkir Dishub Kota Malang: backoffice
admin, pendaftaran publik jukir, penagihan berbasis potensi, pembayaran via
Virtual Account Bank Jatim, dan aplikasi lapangan/mobile.

## Ruang lingkup

| Area | Isi |
| --- | --- |
| Autentikasi | Login web + session + remember-me, login aplikasi mobile, role 0–4, throttle brute-force |
| Master data | Titik parkir (`dishub_titpar`), anggota/koordinator jukir (`dishub_anggota`), penugasan dan shift (`titpargrup`), VA owner |
| Penagihan | Target potensi harian/bulanan/tahunan, rekap realisasi, selisih dan kurang setor |
| Pembayaran | Inquiry/create VA (helper Bank Jatim) + webhook notifikasi pembayaran VA |
| Lapangan | Kendala/dispensasi setoran + bukti foto, distribusi karcis/tiket fisik |
| Pendaftaran | Pendaftaran/perpanjangan KTA jukir, unggah dokumen, verifikasi admin, penerbitan akun |
| Dashboard | Ringkasan pendapatan, peta titik parkir (Leaflet), statistik kecamatan |
| Notifikasi | WhatsApp gateway, push FCM + device token, chat internal + rate limiter |

## Stakeholder

- Admin Dishub (superadmin s.d. pengawas) — operator backoffice.
- Jukir/koordinator — pengguna aplikasi lapangan dan subjek KTA.
- Pendaftar publik — calon jukir yang mendaftar lewat `/register/*`.
- Bank Jatim — penyedia VA/SNAP dan pengirim webhook pembayaran.

## Status

Codebase ini sedang memasuki fase refactor. Aturan main selama fase ini ada di
[10-suggestions.md](10-suggestions.md): amankan konfigurasi dan boundary
auth/webhook dulu, lalu rapikan duplikasi controller dan pindahkan logika
bisnis ke service layer ditemani test karakterisasi.

## Glosarium

| Istilah | Arti |
| --- | --- |
| Titpar | Titik parkir — lokasi Master data parkir |
| Jukir | Juru parkir — anggota operasional (`dishub_anggota`) |
| KTA | Kartu Tanda Anggota jukir |
| Potensi | Target setoran yang ditetapkan per titik parkir |
| Realisasi | Setoran aktual yang masuk (via VA) |
| Selisih | Realisasi minus potensi-setelah-kendala |
| Kendala | Laporan lapangan yang mengurangi target (dispensasi/potongan) |
| VA | Virtual Account Bank Jatim untuk pembayaran setoran |
| SNAP | Standar API pembayaran nasional yang dipakai integrasi bank |
| Koordinator | Jukir yang membawahi anggota di satu titik parkir |
