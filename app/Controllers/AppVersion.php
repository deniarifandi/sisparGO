<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

class AppVersion extends BaseController
{
    /**
     * Public version manifest consumed by the SISPARGO Android app.
     *
     * Update these values when publishing a release. Version codes must match
     * Android's monotonically increasing versionCode (Flutter build number).
     * Keep in sync with sispargo-android/pubspec.yaml and docs/APP_VERSION.md.
     */
    public function index(): ResponseInterface
    {
        return $this->response->setJSON([
            'status' => true,
            'data' => [
                'latest_version' => '2.0.0',
                'latest_version_code' => 18,
                'minimum_version_code' => 10,
                'store_url' => 'https://play.google.com/store/apps/details?id=com.dishubkotabogor.sispargo',
                'message' => 'SISPARGO versi terbaru tersedia. Perbarui aplikasi untuk mendapatkan fitur dan perbaikan terbaru.',
            ],
        ]);
    }
}
