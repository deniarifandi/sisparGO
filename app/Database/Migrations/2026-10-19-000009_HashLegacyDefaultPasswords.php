<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class HashLegacyDefaultPasswords extends Migration
{
    public function up()
    {
        // Dikosongkan 2026-12-15: password legacy hardcoded sudah dihapus dan
        // semua akun lama sudah dimigrasi. Migrasi ini tidak boleh dijalankan
        // ulang; password legacy yang tersisa di-upgrade oleh Home::loginApp
        // saat login berhasil.
    }

    public function down()
    {
        // Never restore plaintext passwords during rollback.
    }
}
