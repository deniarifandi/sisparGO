<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Menyelaraskan baris `privacy` pada legal_documents (dibaca aplikasi lewat
 * GET /api/legal-documents) dengan halaman /privacypolicy.
 */
class SyncPrivacyLegalDocument extends Migration
{
    private const TITLE = 'Kebijakan Privasi SISPARGO Kota Bogor';
    private const EFFECTIVE_DATE = '2026-12-15';
    private const CONTENT = <<<'TEXT'
Kebijakan Privasi SISPARGO Kota Bogor
Tanggal berlaku: 15 Desember 2026

SISPARGO adalah aplikasi layanan perparkiran yang dikelola oleh Dinas Perhubungan Kota Bogor ("kami", "pengelola"). Kebijakan Privasi ini menjelaskan data apa yang kami proses, mengapa data tersebut diproses, bagaimana kami menggunakannya, serta hak dan pilihan yang Anda miliki saat menggunakan aplikasi SISPARGO.

1. Data yang Kami Proses
- Identitas dan profil: nama lengkap, NIK, nomor KK, tempat dan tanggal lahir, jenis kelamin, agama, pekerjaan, pendidikan terakhir, nomor telepon, alamat, serta data wilayah tempat tinggal.
- Akun dan keamanan: ID anggota/username, status akun, status verifikasi, data sesi login, dan token autentikasi aplikasi.
- Dokumen dan foto: foto selfie, foto KTP, foto KK, foto denah, dan dokumen pendukung lain yang Anda unggah untuk pendaftaran, pembaruan profil, perpanjangan KTA, atau laporan kendala.
- Data layanan parkir: data KTA, titik parkir, target/setoran, transaksi, tagihan, virtual account, pengajuan libur/kendala, serta riwayat potensi dan realisasi retribusi.
- Komunikasi: pesan bantuan/chat dengan admin dan laporan kendala yang Anda kirim.
- Data perangkat dan notifikasi: token push notification (FCM), platform perangkat (Android/iOS), serta informasi teknis yang diperlukan untuk mengirim notifikasi dan menjaga keamanan layanan.

2. Kamera, Penyimpanan, dan Izin Perangkat
Aplikasi dapat meminta izin kamera ketika Anda memilih untuk mengambil foto selfie, KTP, KK, atau bukti kendala. Foto yang Anda kirim melalui fitur aplikasi dikirim ke server SISPARGO untuk diproses dan diverifikasi. Aplikasi juga dapat meminta izin penyimpanan untuk memilih atau menyimpan berkas, serta izin notifikasi untuk mengirim pemberitahuan terkait layanan.
Anda dapat menolak atau mencabut izin tersebut melalui pengaturan perangkat. Penolakan izin dapat membatasi fitur tertentu, misalnya pengunggahan dokumen atau penerimaan notifikasi.

3. Penggunaan Data
Data diproses untuk:
- autentikasi login, pengelolaan akun, dan verifikasi anggota/jukir;
- pendaftaran anggota, verifikasi dokumen, penerbitan dan perpanjangan KTA;
- pengelolaan layanan parkir, target/setoran, transaksi, tagihan, virtual account, dan realisasi retribusi;
- pemrosesan laporan kendala, pengajuan libur, perubahan profil, dan komunikasi bantuan;
- pengiriman notifikasi layanan melalui Firebase Cloud Messaging;
- keamanan sistem, pencegahan penyalahgunaan, audit, serta pemenuhan kewajiban hukum.

4. Notifikasi Push dan Layanan Pihak Ketiga
Aplikasi menggunakan layanan Firebase Cloud Messaging (Google) untuk mengirim notifikasi chat dan pemberitahuan layanan. Token perangkat dapat dikirim ke server SISPARGO dan Google untuk keperluan pengiriman notifikasi. Kami tidak menggunakan data Anda untuk iklan, profiling komersial, atau menjual data pribadi. Aplikasi juga dapat memuat peta/tile dari penyedia peta dan layanan teknis lain yang diperlukan untuk menjalankan fitur aplikasi.

5. Penyimpanan, Retensi, dan Keamanan
Data disimpan di server SISPARGO dan/atau basis data pengelola selama diperlukan untuk tujuan layanan, administrasi, penyelesaian sengketa, keamanan, dan kewajiban hukum. Sebagian kecil informasi sesi disimpan di perangkat agar Anda dapat tetap masuk. Kami menerapkan langkah pengamanan teknis dan organisasi yang wajar, termasuk pembatasan akses dan autentikasi, tetapi tidak ada sistem transmisi atau penyimpanan elektronik yang dapat dijamin 100% aman.

6. Pembagian Data
Data dapat dibagikan hanya kepada pihak yang berwenang, penyedia layanan teknis yang membantu operasional SISPARGO (misalnya penyedia hosting, layanan notifikasi, atau layanan peta), atau pihak lain bila diwajibkan oleh hukum. Kami tidak menjual atau menyewakan data pribadi kepada pihak ketiga.

7. Hak Pengguna
- Meminta informasi, akses, koreksi, pembaruan, atau penghapusan data pribadi Anda.
- Menarik atau mengubah izin kamera, penyimpanan, dan notifikasi melalui pengaturan perangkat.
- Menghubungi pengelola untuk pertanyaan atau keberatan terkait pemrosesan data.
Permintaan dapat dibatasi apabila data masih diperlukan untuk layanan, administrasi, atau kewajiban hukum yang berlaku.

8. Anak-anak
Aplikasi ini ditujukan untuk pengguna dewasa/pihak yang berwenang dalam layanan perparkiran dan bukan untuk anak di bawah usia 13 tahun. Kami tidak dengan sengaja mengumpulkan data anak di bawah usia 13 tahun. Jika Anda mengetahui adanya data tersebut, silakan hubungi pengelola agar dapat ditindaklanjuti.

9. Perubahan Kebijakan
Kami dapat memperbarui Kebijakan Privasi ini sewaktu-waktu. Versi terbaru akan ditampilkan di halaman ini dan/atau di aplikasi dengan tanggal berlaku yang diperbarui. Penggunaan layanan setelah pembaruan berarti Anda telah membaca dan memahami kebijakan yang berlaku.

10. Kontak
Pertanyaan, permintaan akses/koreksi/penghapusan data, atau keberatan terkait Kebijakan Privasi ini dapat disampaikan kepada:
Dinas Perhubungan Kota Bogor
Jl. Raya Tajur No. 54, Kel. Pakuan, Kec. Bogor Selatan,
Kota Bogor, Jawa Barat 16134
Melalui fitur Pesan Bantuan/Chat di aplikasi SISPARGO atau layanan pengelola.

Terakhir diperbarui: 15 Desember 2026 · SISPARGO — Dinas Perhubungan Kota Bogor
TEXT;

    public function up()
    {
        $now = date('Y-m-d H:i:s');
        $data = [
            'title' => self::TITLE,
            'content' => self::CONTENT,
            'effective_date' => self::EFFECTIVE_DATE,
            'is_active' => 1,
            'updated_at' => $now,
        ];

        $row = $this->db->table('legal_documents')
            ->where('document_type', 'privacy')
            ->get()
            ->getRowArray();

        if ($row) {
            $this->db->table('legal_documents')
                ->where('legal_id', $row['legal_id'])
                ->update($data);

            return;
        }

        $this->db->table('legal_documents')->insert($data + [
            'document_type' => 'privacy',
            'created_at' => $now,
        ]);
    }

    public function down()
    {
        // Konten lama tidak direkonstruksi; kebijakan yang sudah diperbarui dipertahankan.
    }
}
