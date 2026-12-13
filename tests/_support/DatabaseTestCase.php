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

    protected function setUp(): void
    {
        parent::setUp();

        // Characterization tests exercise the transition mode: signature
        // verification is skipped and only payload validation is asserted.
        $this->hadWebhookSecret = array_key_exists('bankJatim.webhookSecret', $_ENV);
        $this->previousWebhookSecret = $_ENV['bankJatim.webhookSecret'] ?? null;
        $_ENV['bankJatim.webhookSecret'] = '';
        $_SERVER['bankJatim.webhookSecret'] = '';

        $this->db = Database::connect('tests');
        FixtureDatabase::reset($this->db);
    }

    protected function tearDown(): void
    {
        if ($this->hadWebhookSecret) {
            $_ENV['bankJatim.webhookSecret'] = $this->previousWebhookSecret;
        } else {
            unset($_ENV['bankJatim.webhookSecret']);
        }
        unset($_SERVER['bankJatim.webhookSecret']);

        parent::tearDown();
    }
}
