-- Sanitised SQLite schema for automated tests.
-- Mirrors only the columns used by the characterised code paths.
-- `{prefix}` is replaced with the connection prefix by FixtureDatabase.

DROP TABLE IF EXISTS {prefix}pengajuan_pendaftaran_riwayat;
DROP TABLE IF EXISTS {prefix}pengajuan_pendaftaran_anggota;
DROP TABLE IF EXISTS {prefix}dump_transaksi;
DROP TABLE IF EXISTS {prefix}transaksi;
DROP TABLE IF EXISTS {prefix}kendala;
DROP TABLE IF EXISTS {prefix}potensi_riwayat;
DROP TABLE IF EXISTS {prefix}potensi;
DROP TABLE IF EXISTS {prefix}va_owner;
DROP TABLE IF EXISTS {prefix}dishub_titpargrup;
DROP TABLE IF EXISTS {prefix}dishub_titpar;
DROP TABLE IF EXISTS {prefix}dishub_anggota;
DROP TABLE IF EXISTS {prefix}kelurahan;
DROP TABLE IF EXISTS {prefix}retritype;
DROP TABLE IF EXISTS {prefix}legal_documents;
DROP TABLE IF EXISTS {prefix}app_version;
DROP TABLE IF EXISTS {prefix}api_tokens;
DROP TABLE IF EXISTS {prefix}migrations;
DROP TABLE IF EXISTS {prefix}users;

CREATE TABLE {prefix}transaksi (
    transaksi_id INTEGER PRIMARY KEY AUTOINCREMENT,
    transaksi_va TEXT,
    bank_id TEXT,
    transaksi_nominal NUMERIC,
    jenis TEXT,
    transaksi_tanggal TEXT,
    wa_konfirmasi TEXT,
    latestTransactionStatus TEXT,
    transactionStatusDesc TEXT,
    coreReferenceNo TEXT
);

CREATE TABLE {prefix}dump_transaksi (
    transaksi_id INTEGER PRIMARY KEY AUTOINCREMENT,
    transaksi_va TEXT,
    bank_id TEXT,
    transaksi_nominal NUMERIC,
    jenis TEXT,
    transaksi_tanggal TEXT,
    wa_konfirmasi TEXT,
    latestTransactionStatus TEXT,
    transactionStatusDesc TEXT,
    coreReferenceNo TEXT
);

CREATE TABLE {prefix}potensi (
    potensi_id INTEGER PRIMARY KEY AUTOINCREMENT,
    potensi_va TEXT UNIQUE,
    senin NUMERIC,
    selasa NUMERIC,
    rabu NUMERIC,
    kamis NUMERIC,
    jumat NUMERIC,
    sabtu NUMERIC,
    minggu NUMERIC,
    mingguan NUMERIC,
    bulanan NUMERIC,
    tahunan NUMERIC,
    srp NUMERIC
);

CREATE TABLE {prefix}potensi_riwayat (
    potensi_riwayat_id INTEGER PRIMARY KEY AUTOINCREMENT,
    potensi_va TEXT NOT NULL,
    berlaku_mulai TEXT NOT NULL,
    berlaku_sampai TEXT,
    senin NUMERIC NOT NULL DEFAULT 0,
    selasa NUMERIC NOT NULL DEFAULT 0,
    rabu NUMERIC NOT NULL DEFAULT 0,
    kamis NUMERIC NOT NULL DEFAULT 0,
    jumat NUMERIC NOT NULL DEFAULT 0,
    sabtu NUMERIC NOT NULL DEFAULT 0,
    minggu NUMERIC NOT NULL DEFAULT 0,
    mingguan NUMERIC NOT NULL DEFAULT 0,
    bulanan NUMERIC NOT NULL DEFAULT 0,
    tahunan NUMERIC NOT NULL DEFAULT 0,
    created_at TEXT
);

CREATE TABLE {prefix}kendala (
    kendala_id INTEGER PRIMARY KEY AUTOINCREMENT,
    kendala_va TEXT,
    kendala_foto TEXT,
    kendala_alasan TEXT,
    approval TEXT,
    approved_by INTEGER,
    kategori INTEGER,
    created_at TEXT,
    updated_at TEXT,
    deleted_at TEXT
);

CREATE TABLE {prefix}kelurahan (
    id TEXT PRIMARY KEY,
    kecamatan_id TEXT,
    kecamatan_nama TEXT,
    kelurahan_nama TEXT,
    kabupaten_kota TEXT,
    provinsi TEXT
);

CREATE TABLE {prefix}retritype (
    retritype_id INTEGER PRIMARY KEY AUTOINCREMENT,
    retrytipe_nama TEXT NOT NULL
);

CREATE TABLE {prefix}users (
    user_id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT,
    password TEXT,
    nama TEXT,
    role INTEGER
);

CREATE TABLE {prefix}migrations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    version TEXT NOT NULL,
    class TEXT NOT NULL,
    "group" TEXT,
    namespace TEXT,
    time INTEGER,
    batch INTEGER
);

CREATE TABLE {prefix}app_version (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    latest_version TEXT NOT NULL,
    latest_version_code INTEGER DEFAULT 0,
    minimum_version_code INTEGER DEFAULT 0,
    store_url TEXT,
    message TEXT,
    updated_by INTEGER,
    created_at TEXT,
    updated_at TEXT
);

CREATE TABLE {prefix}api_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    token TEXT NOT NULL,
    created_at TEXT
);

CREATE TABLE {prefix}kta_perpanjangan (
    perpanjangan_id INTEGER PRIMARY KEY AUTOINCREMENT,
    anggota_id INTEGER NOT NULL,
    titpargrup_id INTEGER,
    nomor_kta TEXT,
    masa_berlaku_lama TEXT,
    masa_berlaku_baru TEXT,
    status TEXT DEFAULT 'menunggu',
    alasan_penolakan TEXT,
    anggota_ids TEXT,
    dokumen TEXT,
    diproses_oleh INTEGER,
    diproses_at TEXT,
    created_at TEXT,
    updated_at TEXT
);

CREATE TABLE {prefix}legal_documents (
    legal_id INTEGER PRIMARY KEY AUTOINCREMENT,
    document_type TEXT NOT NULL,
    title TEXT NOT NULL,
    content TEXT NOT NULL,
    effective_date TEXT,
    is_active INTEGER DEFAULT 1,
    created_at TEXT,
    updated_at TEXT
);

CREATE TABLE {prefix}dishub_anggota (
    anggota_id INTEGER PRIMARY KEY AUTOINCREMENT,
    password TEXT,
    anggota_noreg TEXT,
    anggota_newnoreg TEXT,
    anggota_nama TEXT,
    anggota_noktp TEXT UNIQUE,
    anggota_alamat TEXT,
    anggota_tgllhr TEXT,
    anggota_tmplhr TEXT,
    anggota_jnsklm TEXT,
    anggota_peker TEXT,
    anggota_pente TEXT,
    anggota_nohp TEXT,
    anggota_klrhnid TEXT,
    anggota_staagamaid INTEGER,
    anggota_foto TEXT,
    foto_ktp TEXT,
    foto_kk TEXT,
    nomor_kk TEXT,
    anggota_status INTEGER DEFAULT 3,
    anggota_cid INTEGER DEFAULT 0,
    anggota_cdate TEXT,
    pendaftaran_id INTEGER UNIQUE,
    must_change_password INTEGER DEFAULT 0,
    created_at TEXT,
    updated_at TEXT,
    deleted_at TEXT
);

CREATE TABLE {prefix}dishub_titpar (
    titpar_id INTEGER PRIMARY KEY AUTOINCREMENT,
    titpar_noreg TEXT,
    titpar_newnoreg TEXT,
    titpar_namatempat TEXT,
    titpar_lokasi TEXT,
    titpar_pmlknama TEXT,
    titpar_klrhnid TEXT,
    titpar_retritypeid INTEGER,
    titpar_longitude TEXT,
    titpar_latitude TEXT,
    titpar_alihfungsi INTEGER,
    zona_id INTEGER,
    titpar_denah TEXT,
    titpar_jenis_kendaraan TEXT,
    titpar_status INTEGER DEFAULT 3
);

CREATE TABLE {prefix}dishub_titpargrup (
    titpargrup_id INTEGER PRIMARY KEY AUTOINCREMENT,
    titpargrup_titparid INTEGER NOT NULL DEFAULT 0,
    titpargrup_anggotaid INTEGER NOT NULL DEFAULT 0,
    titpargrup_masaberlakustart TEXT,
    titpargrup_masaberlakuend TEXT,
    titpargrup_status INTEGER DEFAULT 3,
    titpargrup_staanggota TEXT DEFAULT 'ANGGOTA',
    titpargrup_namashift INTEGER,
    titpargrup_shifthari TEXT,
    titpargrup_shiftjammulai TEXT,
    titpargrup_shiftjamselesai TEXT
);

CREATE TABLE {prefix}va_owner (
    va_owner_id INTEGER PRIMARY KEY AUTOINCREMENT,
    va_owner_anggotaid TEXT NOT NULL,
    va_owner_titparid TEXT,
    va_owner_titpargrupid TEXT,
    va_owner_va TEXT NOT NULL UNIQUE,
    va_owner_nama TEXT,
    va_owner_hp TEXT,
    va_owner_email TEXT,
    va_owner_expired TEXT,
    deleted_at TEXT
);

CREATE TABLE {prefix}pengajuan_pendaftaran_anggota (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nomor_pengajuan TEXT NOT NULL UNIQUE,
    request_id TEXT NOT NULL UNIQUE,
    payload_hash TEXT NOT NULL,
    nama_lengkap TEXT NOT NULL,
    nik TEXT NOT NULL UNIQUE,
    tanggal_lahir TEXT,
    alamat_lengkap TEXT,
    status TEXT NOT NULL DEFAULT 'menunggu',
    catatan_verifikasi TEXT,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL,
    nomor_kk TEXT,
    no_handphone TEXT,
    tempat_lahir TEXT,
    jenis_kelamin TEXT,
    provinsi TEXT,
    kabupaten_kota TEXT,
    kecamatan_id TEXT,
    kelurahan_id TEXT,
    pekerjaan TEXT,
    pendidikan_terakhir TEXT,
    agama TEXT,
    pas_foto TEXT,
    dokumen_ktp TEXT,
    dokumen_kk TEXT,
    diproses_oleh TEXT,
    diproses_at TEXT,
    anggota_id INTEGER UNIQUE
);

CREATE TABLE {prefix}pengajuan_pendaftaran_riwayat (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    pengajuan_id INTEGER NOT NULL,
    aksi TEXT NOT NULL,
    status_awal TEXT,
    status_akhir TEXT NOT NULL,
    catatan TEXT,
    aktor TEXT NOT NULL,
    request_id TEXT,
    payload_hash TEXT,
    data_sebelum TEXT,
    data_sesudah TEXT NOT NULL,
    created_at TEXT NOT NULL,
    UNIQUE (pengajuan_id, request_id)
);
