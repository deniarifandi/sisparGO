<?php

namespace Tests\Support;

use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use Tests\Support\Database\FixtureDatabase;

/**
 * Base class for tests that need the sanitised SQLite fixture database.
 */
abstract class DatabaseTestCase extends CIUnitTestCase
{
    protected $db;

    private bool $hadWebhookSecret = false;
    private mixed $previousWebhookSecret = null;
    private bool $hadBankEnabled = false;

    protected function setUp(): void
    {
        parent::setUp();

        // Integrasi bank diuji dalam mode aktif dengan secret uji; webhook
        // menolak request selama `enabled = false`.
        $config = config('BankJatim');
        $this->hadBankEnabled = $config->enabled;
        $this->hadWebhookSecret = $config->webhookSecret !== '';
        $this->previousWebhookSecret = $config->webhookSecret;
        $config->enabled = true;
        $config->webhookSecret = 'test-webhook-secret';

        $this->db = Database::connect('tests');
        FixtureDatabase::reset($this->db);
    }

    protected function tearDown(): void
    {
        $config = config('BankJatim');
        $config->enabled = $this->hadBankEnabled;
        $config->webhookSecret = $this->hadWebhookSecret ? (string) $this->previousWebhookSecret : '';

        parent::tearDown();
    }
}
