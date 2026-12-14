<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 *
 * Matriks filter (lihat docs/03-architecture.md):
 * - baca backoffice  : authGuard (role 0-4)
 * - tulis operasional: authGuard + role:0,1,2,3 (Pengawas/role 4 read-only)
 * - kelola user      : role:0,1,2
 * - maintenance      : role:0
 */

// ============================================================
// AUTHENTICATION (PUBLIC)
// ============================================================
    $routes->get('login', 'Home::login');
    $routes->post('auth/login', 'Home::loginPost', ['filter' => 'csrf']);
    $routes->post('logout', 'Home::logout', ['filter' => 'csrf']);
    $routes->get('privacypolicy', 'Home::privacypolicy');

// ============================================================
// PUBLIC & GUEST DASHBOARD / REGISTRATION
// ============================================================
    $routes->get('publicdashboard', 'Home::publicdashboard');
    $routes->get('titpar/public', 'Home::titparPublic');
    $routes->get('anggota/public', 'Home::anggotaPublic');
    $routes->get('app', 'AppController::index');

    // Public registration uses session `progress_nik` (NIK + tanggal lahir).
    // Semua form sudah membawa token CSRF.
    $routes->group('register', ['filter' => 'csrf'], function ($routes) {
        $routes->get('/', 'RegisterController::landing');
        $routes->get('form', 'RegisterController::register');
        $routes->post('save', 'RegisterController::registersave');
        $routes->post('update', 'RegisterController::update');
        $routes->get('progress', 'RegisterController::progressView');
        $routes->post('progress', 'RegisterController::progress');
        $routes->get('logout', 'RegisterController::logout');
        // Catatan admin: jangan bisa ditulis anonim.
        $routes->post('save-catatan', 'KtaController::saveCatatan', ['filter' => 'authGuard']);

        // Public Registration: Titik Parkir
        $routes->group('titpar', function ($routes) {
            $routes->get('add', 'TitparController::add');
            $routes->get('edit/(:num)', 'TitparController::edit/$1');
            $routes->post('save', 'TitparController::save');
            $routes->post('save/(:num)', 'TitparController::save/$1');
            $routes->get('delete/(:num)', 'TitparController::delete/$1');
        });

        // Public Registration: Anggota
        $routes->group('anggota', function ($routes) {
            $routes->get('add', 'AnggotaController::add');
            $routes->get('edit/(:num)', 'AnggotaController::edit/$1');
            $routes->post('save', 'AnggotaController::save');
            $routes->post('save/(:num)', 'AnggotaController::save/$1');
            $routes->get('delete/(:num)', 'AnggotaController::delete/$1');
        });
    });

    // Kendala: endpoint aplikasi jukir (mobile). Wajib token per-user
    // (api_tokens); controller memeriksa kepemilikan ID/VA.
    // Endpoint backoffice/admin ada di grup authGuard.
    $routes->group('kendala', ['filter' => 'authToken'], function ($routes) {
        $routes->get('getvalist/(:num)', 'SisparmaApp::getvalist/$1');
        $routes->post('upload', 'SisparmaApp::upload');
        $routes->get('getdata/(:num)', 'SisparmaApp::getdata/$1');
        $routes->get('history/(:num)', 'SisparmaApp::history/$1');
    });

// ============================================================
// BACKOFFICE & PROTECTED ROUTES (REQUIRES AUTHGUARD)
// ============================================================
$routes->group('', ['filter' => 'authGuard'], function ($routes) {

    $manage = ['filter' => 'role:0,1,2,3'];   // tulis operasional
    $staff  = ['filter' => 'role:0,1,2'];     // kelola user
    $root   = ['filter' => 'role:0'];         // maintenance

    // HOME / DASHBOARD (baca: semua role)
    $routes->get('/', 'Home::index');
    $routes->get('commandcenter', 'Home::commandcenter');
    $routes->get('titpar/count', 'Home::titparCount');
    $routes->get('pendapatanhariini', 'Home::getPendapatanHariIni');
    $routes->get('targetsetoranbulanan', 'Home::targetSetoranBulanan');
    $routes->get('targetsetoranbulanankecamatan/(:num)', 'Home::targetSetoranBulananKecamatan/$1');
    $routes->get('getpotensicek', 'Home::getPotensiCek');

    // Maintenance: pull source code from the configured Git repository.
    $routes->get('maintenance/git-pull', 'SystemMaintenance::gitPull', $root);
    $routes->post('maintenance/git-pull', 'SystemMaintenance::runGitPull', ['filter' => ['csrf', 'role:0']]);

    // LEGAL DOCUMENTS (backoffice). Public consumers use api/legal-documents.
    $routes->get('legal-documents', 'LegalDocuments::index');
    $routes->post('legal-documents/save', 'LegalDocuments::save', ['filter' => ['csrf', 'role:0,1,2,3']]);

    // USER MANAGEMENT
    $routes->group('user', function ($routes) use ($staff) {
        $routes->get('list', 'Home::userlist', $staff);
        $routes->post('data', 'Home::userdata', $staff);
        $routes->get('create', 'Home::usercreate', $staff);
        $routes->post('store', 'Home::userstore', $staff);
        // Semua role boleh membuka profil sendiri; hak atas user lain
        // diperiksa Home::canManageUser (hierarki role).
        $routes->get('edit/(:num)', 'Home::useredit/$1');
        $routes->post('update/(:num)', 'Home::userupdate/$1', $staff);
        $routes->post('userdelete/(:num)', 'Home::userdelete/$1', $staff);
        $routes->get('login-attempts', 'Home::loginAttempts', ['filter' => 'role:0']);
        $routes->post('login-attempts/reset', 'Home::resetLoginAttempts', ['filter' => ['csrf', 'role:0']]);
    });

    // VA OWNER
    $routes->group('va-owner', function ($routes) use ($manage) {
        $routes->get('/', 'VaOwnerController::index');
        $routes->get('create', 'VaOwnerController::create');
        $routes->post('store', 'VaOwnerController::store', $manage);
        $routes->get('edit/(:num)', 'VaOwnerController::edit/$1');
        $routes->post('update/(:num)', 'VaOwnerController::update/$1', $manage);
        $routes->get('delete/(:num)', 'VaOwnerController::delete/$1', $manage);
        $routes->get('undelete/(:num)', 'VaOwnerController::undelete/$1', $manage);
        $routes->post('data', 'VaOwnerController::data');
        $routes->get('getaccesstoken', 'VaOwnerController::getaccesstoken');
        $routes->get('get_titpar_anggota/(:num)', 'VaOwnerController::getTitparWithAnggota/$1');
        $routes->get('other-titpar/(:num)/(:num)','VaOwnerController::getOtherTitpar/$1/$2');
    });

    $routes->get('updatingberita/(:num)', 'VaOwnerController::updatingberita/$1', $manage);
    $routes->get('sendupdate/(:num)/(:num)', 'VaOwnerController::sendupdate/$1/$2', $manage);

    // TRANSAKSI
    $routes->group('transaksi', function ($routes) use ($manage) {
        $routes->get('/', 'Transaksi::index');
        $routes->get('create', 'Transaksi::create');
        $routes->post('store', 'Transaksi::store', $manage);
        $routes->get('edit/(:num)', 'Transaksi::edit/$1');
        $routes->post('update/(:num)', 'Transaksi::update/$1', $manage);
        $routes->get('delete/(:num)', 'Transaksi::delete/$1', $manage);
        $routes->post('data', 'Transaksi::data');
        $routes->get('gettransaksibulanan/(:num)/(:num)', 'Transaksi::getTransaksiBulanan/$1/$2');
        $routes->get('send/(:any)', 'Transaksi::send_konfirmasi/$1', $manage);
        $routes->get('invoice/(:segment)', 'Transaksi::invoice/$1');
        $routes->get('va/(:any)','Transaksi::transaksiVa/$1');
    });

    // POTENSI & TAGIHAN
    // Perubahan potensi hanya untuk Admin Utama ke atas (role 0-2).
    $potensiManage = ['filter' => 'role:0,1,2'];

    $routes->group('potensi', function ($routes) use ($manage, $potensiManage) {
        $routes->get('/', 'Potensi::index');
        $routes->get('create/(:num)', 'Potensi::create/$1', $potensiManage);
        $routes->post('store/(:num)', 'Potensi::store/$1', $potensiManage);
        $routes->get('edit/(:num)', 'Potensi::edit/$1', $potensiManage);
        $routes->post('update/(:num)', 'Potensi::update/$1', $potensiManage);
        $routes->get('riwayat/edit/(:num)', 'Potensi::editRiwayat/$1', $potensiManage);
        $routes->post('riwayat/update/(:num)', 'Potensi::updateRiwayat/$1', $potensiManage);
        $routes->post('riwayat/delete/(:num)', 'Potensi::deleteRiwayat/$1', $potensiManage);
        $routes->get('delete/(:num)', 'Potensi::delete/$1', $potensiManage);
        $routes->post('data', 'Potensi::data');
        $routes->get('send/(:any)', 'Potensi::send_konfirmasi/$1', $manage);
        $routes->get('invoice/(:segment)', 'Potensi::invoice/$1');
        $routes->get('realisasi', 'Potensi::realisasi');
        $routes->post('datatagihan', 'Potensi::datatagihan');
        $routes->get('realisasi/tahunan', 'Potensi::realisasitahunan');
        $routes->post('datatagihan/tahunan', 'Potensi::datatagihantahunan');
        $routes->get('export', 'Potensi::export');
        $routes->get('export-resume', 'Potensi::exportResume');
    });

    // TIKET
    $routes->group('tiket', function ($routes) use ($manage) {
        $routes->get('/', 'Tiket::index');
        $routes->post('data', 'Tiket::data');
        $routes->get('pesan/(:any)', 'Tiket::pesan/$1');
        $routes->post('store', 'Tiket::store', $manage);
        $routes->post('update/(:any)', 'Tiket::update/$1', $manage);
        $routes->get('histori', 'Tiket::histori');
        $routes->post('datahistori', 'Tiket::datahistori');
        $routes->get('edit/(:any)', 'Tiket::edit/$1');
        $routes->get('print/(:any)', 'Tiket::print/$1');
    });

    // ANGGOTA
    $routes->group('anggota', function ($routes) use ($manage) {
        $routes->get('/', 'Anggota::index');
        $routes->get('detail/(:num)', 'Anggota::detail/$1');
        $routes->get('detail-data/(:num)', 'Anggota::detailData/$1');
        $routes->post('data', 'Anggota::data');
        $routes->post('password/(:num)', 'Anggota::resetPassword/$1', ['filter' => ['csrf', 'role:0,1,2,3']]);
        $routes->get('create', 'Anggota::create');
        $routes->get('wilayah/provinsi', 'Anggota::provinsi');
        $routes->get('wilayah/kabupaten/(:segment)', 'Anggota::kabupaten/$1');
        $routes->get('wilayah/kecamatan/(:segment)', 'Anggota::kecamatan/$1');
        $routes->get('wilayah/kelurahan/(:segment)', 'Anggota::kelurahan/$1');
        $routes->post('store', 'Anggota::store', $manage);
        $routes->get('edit/(:num)', 'Anggota::edit/$1');
        $routes->post('update/(:num)', 'Anggota::update/$1', $manage);
        $routes->get('delete/(:num)', 'Anggota::delete/$1', $manage);
        $routes->get('undelete/(:num)', 'Anggota::undelete/$1', $manage);
    });

    // TITPAR
    $routes->group('titpar', function ($routes) use ($manage) {
        $routes->get('/', 'Titpar::index');
        $routes->post('data', 'Titpar::data');
        $routes->get('create', 'Titpar::create');
        $routes->post('store', 'Titpar::store', $manage);
        $routes->get('edit/(:num)', 'Titpar::edit/$1');
        $routes->post('update/(:num)', 'Titpar::update/$1', $manage);
        $routes->get('delete/(:num)', 'Titpar::delete/$1', $manage);
        $routes->get('undelete/(:num)', 'Titpar::undelete/$1', $manage);

        $routes->get('manage/(:num)', 'Titpar::manage/$1');
        $routes->get('print-penunjukan/(:num)', 'Titpar::printPenunjukan/$1');
        $routes->post('upload-penunjukan/(:num)', 'Titpar::uploadPenunjukan/$1', ['filter' => ['csrf', 'role:0,1,2,3']]);
        $routes->get('surat-penunjukan/(:num)', 'Titpar::suratPenunjukan/$1');
        $routes->get('print-kta/(:num)', 'Titpar::printKta/$1');
        $routes->post('update-masa-berlaku/(:num)', 'Titpar::updateMasaBerlaku/$1', $manage);
        $routes->post('update-masa-berlaku-anggota/(:num)', 'Titpar::updateMasaBerlakuAnggota/$1', $manage);

        $routes->post('add-koordinator/(:num)', 'Titpar::addKoordinator/$1', $manage);
        $routes->post('add-anggota/(:num)', 'Titpar::addAnggota/$1', $manage);

        $routes->get('search-anggota/(:num)', 'Titpar::searchAnggota/$1');
        $routes->get('search-koordinator/(:num)', 'Titpar::searchKoordinator/$1');
        $routes->post('remove-koordinator/(:num)','Titpar::removeKoordinator/$1', $manage);
        $routes->post('remove-anggota/(:num)','Titpar::removeAnggota/$1', $manage);

        $routes->post('assign-anggota/(:num)','Titpar::assignAnggota/$1', $manage);
        $routes->post('change-coordinator/(:num)','Titpar::changeCoordinator/$1', $manage);

        $routes->post('replace-koordinator/(:num)','Titpar::replaceKoordinator/$1', $manage);

        $routes->get('search-koordinator-replacement/(:num)','Titpar::searchKoordinatorReplacement/$1');
        $routes->post('update-shift/(:num)', 'Titpar::updateShift/$1', $manage);
        $routes->post('make-koordinator/(:num)', 'Titpar::makeKoordinator/$1', $manage);
    });

    // TITPAR GRUP
    $routes->group('titpargrup', function ($routes) use ($manage) {
        $routes->get('/', 'Titpargrup::index');
        $routes->post('data', 'Titpargrup::data');
        $routes->get('create', 'Titpargrup::create');
        $routes->post('store', 'Titpargrup::store', $manage);
        $routes->get('edit/(:num)', 'Titpargrup::edit/$1');
        $routes->post('update/(:num)', 'Titpargrup::update/$1', $manage);
        $routes->get('delete/(:num)', 'Titpargrup::delete/$1', $manage);
    });

    // KENDALA (BACKOFFICE/ADMIN)
    $routes->get('kendalaindex', 'SisparmaApp::kendalaindex');
    $routes->post('kendaladata', 'SisparmaApp::kendaladata');
    $routes->get('kendalaadmin', 'SisparmaApp::kendalaAdminForm', $manage);
    $routes->post('kendalaadminsave', 'SisparmaApp::kendalaAdminSave', $manage);
    $routes->group('kendala', function ($routes) use ($manage) {
        $routes->post('approve', 'SisparmaApp::approve', $manage);
        $routes->post('reject', 'SisparmaApp::reject', $manage);
        $routes->post('updatePotongan', 'SisparmaApp::updatePotongan', $manage);
    });

    // ADMIN PERIJINAN / KTA (NAMESPACE: Admin)
    $routes->group('admin', ['namespace' => 'App\Controllers\Admin'], function ($routes) use ($manage) {
        $routes->post('maintenance/hash-legacy-passwords', 'MaintenanceController::hashLegacyPasswords', ['filter' => ['csrf', 'role:0']]);
        $routes->get('pendaftaran-anggota', 'PendaftaranAnggotaController::index', ['filter' => 'role:0,1,2,3']);
        $routes->post('pendaftaran-anggota/perbaikan/(:num)', 'PendaftaranAnggotaController::requestCorrection/$1', ['filter' => ['csrf', 'role:0,1,2,3']]);
        $routes->post('pendaftaran-anggota/approve/(:num)', 'PendaftaranAnggotaController::approve/$1', ['filter' => ['csrf', 'role:0,1,2,3']]);
        $routes->post('pendaftaran-anggota/reject/(:num)', 'PendaftaranAnggotaController::reject/$1', ['filter' => ['csrf', 'role:0,1,2,3']]);
        $routes->get('pendaftaran-anggota/detail/(:num)', 'PendaftaranAnggotaController::detail/$1', ['filter' => 'role:0,1,2,3']);
        $routes->get('pendaftaran-anggota/dokumen/(:num)/(:segment)', 'PendaftaranAnggotaController::document/$1/$2', ['filter' => 'role:0,1,2,3']);

        $routes->group('register', function ($routes) use ($manage) {
            $routes->get('/', 'RegisterController::index');
            $routes->get('detail/(:num)', 'RegisterController::detail/$1');
            $routes->post('update-informasi', 'RegisterController::updateInformasi', $manage);
            $routes->post('update-foto', 'RegisterController::updateFoto', $manage);
            $routes->post('approve', 'RegisterController::approveMember', $manage);
            $routes->get('print-penunjukan/(:num)', 'RegisterController::printPenunjukan/$1');
        });

        $routes->group('titpar', function ($routes) use ($manage) {
            $routes->get('detail/(:num)', 'TitparController::detail/$1');
            $routes->post('update/(:num)', 'TitparController::update/$1', $manage);
            $routes->post('kondisi/(:num)', 'TitparController::updateKondisi/$1', $manage);
            $routes->post('potensi/(:num)', 'TitparController::updatePotensi/$1', $manage);
            $routes->post('upload/(:num)', 'TitparController::updateFoto/$1', $manage);
            $routes->get('print/(:num)', 'TitparController::print/$1');
        });

        $routes->group('anggota', function ($routes) use ($manage) {
            $routes->get('detail/(:num)', 'AnggotaController::detail/$1');
            $routes->post('update/(:num)', 'AnggotaController::update/$1', $manage);
            $routes->post('upload/(:num)', 'AnggotaController::updateFoto/$1', $manage);
        });
        $routes->group('anggota-perubahan', function ($routes) use ($manage) {
            $routes->get('/', 'AnggotaPerubahanController::index');
            $routes->post('approve/(:num)', 'AnggotaPerubahanController::approve/$1', $manage);
            $routes->post('reject/(:num)', 'AnggotaPerubahanController::reject/$1', $manage);
            $routes->post('rotate-file/(:segment)', 'AnggotaPerubahanController::rotateFile/$1', $manage);
        });
        $routes->group('kta-perpanjangan', function ($routes) use ($manage) {
            $routes->get('/', 'KtaPerpanjanganController::index');
            $routes->post('data', 'KtaPerpanjanganController::data');
            $routes->get('members/(:num)', 'KtaPerpanjanganController::members/$1');
            $routes->post('approve/(:num)', 'KtaPerpanjanganController::approve/$1', $manage);
            $routes->post('reject/(:num)', 'KtaPerpanjanganController::reject/$1', $manage);
            $routes->post('rotate/(:num)/(:segment)', 'KtaPerpanjanganController::rotate/$1/$2', $manage);
            $routes->post('rotate-file/(:segment)', 'KtaPerpanjanganController::rotateFile/$1', $manage);
        });
    });

    // BACKOFFICE KTA
    $routes->post('register/save-catatan', 'Admin\RegisterController::saveCatatan', $manage); // Admin context fallback
    $routes->post('kta/data', 'Admin\RegisterController::data');
    $routes->group('perijinan', function ($routes) {
        $routes->get('/', 'RegisterController::admin');
    });
    $routes->post('kta/registeranggota', 'KtaController::registerAnggota', $manage);
    $routes->post('kta/approve', 'KtaController::approve', $manage);
    $routes->post('kta/reject', 'KtaController::reject', $manage);
    $routes->post('kta/penunjukan-upload', 'KtaUploadController::uploadPenunjukan', $manage);

    // CHAT (BACKEND INTERFACE)
    $routes->group('chat-room', function ($routes) use ($manage) {
        $routes->get('/', 'ChatRoom::index');
        $routes->post('data', 'ChatRoom::data');
        $routes->get('(:num)', 'ChatMessage::index/$1');
        $routes->get('(:num)/messages', 'ChatMessage::fetch/$1');
        $routes->post('send', 'ChatMessage::send', $manage);
        $routes->get('new', 'ChatRoom::new');
        $routes->post('admin-start', 'ChatRoom::adminStart', $manage);
        $routes->get('search-client', 'ChatRoom::searchClient');
    });

    // IMPORT
    $routes->get('import', 'ImportController::import');
    $routes->post('import-csv', 'ImportController::importCsv', $manage);
    $routes->get('import/photos', 'ImportController::downloadAllPhotos', $manage);
    $routes->get('import/sync-anggota-foto', 'ImportController::syncAnggotaFoto', $manage);
    $routes->match(['get', 'post'], 'import/anggota-foto-json', 'ImportController::importAnggotaFotoJson', ['filter' => ['csrf', 'role:0,1,2,3']]);
    $routes->get('import/anggota-foto-json/hasil', 'ImportController::hasilImportAnggotaFotoJson', $manage);

    // BANK JATIM API INTEGRATION
    $routes->group('api/jatim', function ($routes) use ($manage) {
        $routes->get('getaccesstoken', 'JatimController::get_access_token', $manage);
        $routes->get('signatureaccesstoken', 'JatimController::signature_access_token', $manage);
        $routes->get('getsignature', 'Jatim::getSignature', $manage);
        $routes->get('inquiry-va', 'Jatim::inquiryva', $manage);
        $routes->get('create-va', 'Jatim::createva', $manage);
    });
});

// ============================================================
// MOBILE & THIRD-PARTY API ENDPOINTS (BYPASS AUTHGUARD FOR TOKEN/WEBHOOK)
// ============================================================
$routes->group('api', function ($routes) {
    $routes->get('app/version', 'AppVersion::index');
    $routes->get('legal-documents', 'LegalDocuments::apiIndex');
    $routes->post('pendaftaran-anggota/perbaikan/data', 'PengajuanPendaftaran::revisionData');
    $routes->post('pendaftaran-anggota/perbaikan', 'PengajuanPendaftaran::revise');
    $routes->post('pendaftaran-anggota/status', 'PengajuanPendaftaran::status');
    $routes->post('pendaftaran-anggota/cek-nik', 'PengajuanPendaftaran::checkNik');
    $routes->post('pendaftaran-anggota', 'PengajuanPendaftaran::store');
    // Public geographic reference data for registration (no member data).
    $routes->get('wilayah/provinsi', 'Anggota::apiProvinsi');
    $routes->get('wilayah/kabupaten/(:segment)', 'Anggota::apiKabupaten/$1');
    $routes->get('wilayah/kecamatan/(:segment)', 'Anggota::apiKecamatan/$1');
    $routes->get('wilayah/kelurahan/(:segment)', 'Anggota::apiKelurahan/$1');

    // App Authentication & Core Data
    $memberApi = ['filter' => 'authToken'];

    $routes->post('loginapp', 'Home::loginApp');
    $routes->post('loginapp/ganti-password-awal', 'Home::changeInitialPassword');
    $routes->get('listTransaksiApp/(:num)', 'SisparmaApp::listTransaksiApp/$1', $memberApi);
    $routes->get('listTagihanApp/(:num)', 'SisparmaApp::listTagihanApp/$1', $memberApi);
    $routes->get('detailVaApp/(:num)', 'SisparmaApp::detailVaApp/$1', $memberApi);
    $routes->get('transaksi/va/(:num)/potensi-realisasi', 'PotensiRealisasiApi::bulanan/$1', $memberApi);
    $routes->get('transaksi/va/(:num)/potensi-realisasi/tahunan', 'PotensiRealisasiApi::tahunan/$1', $memberApi);
    $routes->get('detailAnggotaApp/(:num)', 'SisparmaApp::detailAnggotaApp/$1', $memberApi);
    $routes->get('detailTitparApp/(:num)', 'SisparmaApp::detailTitparApp/$1', $memberApi);
    $routes->get('targetSetoranApp/(:num)', 'SisparmaApp::targetSetoranApp/$1', $memberApi);
    $routes->get('kekuranganTagihanApp/(:num)', 'SisparmaApp::kekuranganTagihanApp/$1', $memberApi);
    $routes->get('profilApp/(:num)', 'SisparmaApp::profilApp/$1', $memberApi);
    $routes->get('kta/perpanjangan/(:num)', 'SisparmaApp::listPerpanjanganKta/$1', $memberApi);
    $routes->get('kta/perpanjangan/(:num)/members', 'SisparmaApp::anggotaPerpanjanganKta/$1', $memberApi);
    $routes->get('anggotaAktifApp', 'SisparmaApp::anggotaAktifApp', $memberApi);
    $routes->post('kta/perpanjangan/(:num)', 'SisparmaApp::ajukanPerpanjanganKta/$1', $memberApi);
    $routes->get('kta/perpanjangan/(:num)/status', 'SisparmaApp::statusPerpanjanganKta/$1', $memberApi);
    $routes->post('profilApp/(:num)/perubahan', 'SisparmaApp::ajukanPerubahanProfil/$1', $memberApi);
    $routes->get('profilApp/(:num)/perubahan', 'SisparmaApp::statusPerubahanProfil/$1', $memberApi);
    $routes->get('ktaAnggotaApp/(:num)', 'Titpar::ktaAnggotaApi/$1', $memberApi);
    $routes->get('ktaProfilApp/(:num)', 'Titpar::ktaProfilApi/$1', $memberApi);

    // KTA Upload API
    $routes->post('upload/(:segment)', 'KtaUploadController::upload/$1');
    $routes->group('upload', function ($routes) {
        $routes->post('kesanggupan', 'KtaUploadController::kesanggupan');
        $routes->post('keberatan', 'KtaUploadController::keberatan');
        $routes->post('denah', 'KtaUploadController::denah');
        $routes->post('kk', 'KtaUploadController::kk');
        $routes->post('berita_acara', 'KtaUploadController::uploadBeritaAcara');
        $routes->post('penunjukan', 'KtaUploadController::uploadPenunjukan');
    });

    // Internal Messenger API
    $routes->post('device-token', 'api\DeviceToken::register', ['filter' => 'authToken']);
    $routes->post('chat/start', 'ChatRoom::start', ['filter' => 'authToken']);
    $routes->get('chat/unread', 'api\ChatMessage::unread', ['filter' => 'authToken']);
    $routes->get('chat/unread/(:num)', 'api\ChatMessage::unread/$1', ['filter' => 'authToken']);
    $routes->get('chat/(:num)/messages', 'api\ChatMessage::messages/$1', ['filter' => 'authToken']);
    $routes->post('chat/send', 'api\ChatMessage::send', ['filter' => 'authToken']);

    // Webhook Callback Core Bank Jatim (VA Notification)
    $routes->post('v1.0/transfer-va/va-notify', 'Sisparma::va_notify');
});
