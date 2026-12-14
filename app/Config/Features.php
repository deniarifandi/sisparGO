<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Saklar fitur yang tidak dipakai/tidak siap di lingkungan ini.
 * Atur lewat `.env`, contoh: `feature.import = false`.
 */
class Features extends BaseConfig
{
    /** Import CSV/XLSX dan sinkron foto (mengarah ke server lama). */
    public bool $importEnabled = false;

    public function __construct()
    {
        parent::__construct();

        $this->importEnabled = filter_var(env('feature.import', false), FILTER_VALIDATE_BOOLEAN);
    }
}
