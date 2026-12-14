<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Integrasi Bank Jatim (VA/SNAP).
 *
 * Saat ini proyek BELUM terhubung ke bank. Biarkan `enabled = false` dan
 * kredensial kosong. Isi nilai sebenarnya hanya di environment deploy
 * (jangan commit `.env`).
 *
 * Webhook `POST /api/v1.0/transfer-va/va-notify` menolak semua request selama
 * `enabled = false`, sehingga tidak ada data pembayaran palsu yang masuk.
 */
class BankJatim extends BaseConfig
{
    /** Aktifkan hanya setelah kontrak dan kredensial bank siap. */
    public bool $enabled = false;

    /** Secret untuk verifikasi X-SIGNATURE webhook (wajib bila enabled). */
    public string $webhookSecret = '';

    /** Kredensial SNAP. */
    public string $partnerId = '';
    public string $clientId15088 = '';
    public string $clientSecret15088 = '';
    public string $clientId10325 = '';
    public string $clientSecret10325 = '';

    /** Endpoint bank (placeholder, ganti saat integrasi aktif). */
    public string $baseUrl = 'https://majapahit.bankjatim.co.id/snap/rest';

    public function __construct()
    {
        parent::__construct();

        $this->enabled           = filter_var(env('bankJatim.enabled', false), FILTER_VALIDATE_BOOLEAN);
        $this->webhookSecret     = (string) env('bankJatim.webhookSecret', '');
        $this->partnerId         = (string) env('bankJatim.partnerId', '');
        $this->clientId15088     = (string) env('bankJatim.clientId_15088', '');
        $this->clientSecret15088 = (string) env('bankJatim.clientSecret_15088', '');
        $this->clientId10325     = (string) env('bankJatim.clientId_10325', '');
        $this->clientSecret10325 = (string) env('bankJatim.clientSecret_10325', '');
        $this->baseUrl           = (string) env('bankJatim.baseUrl', $this->baseUrl);
    }
}
