<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Manifest versi aplikasi Android yang dikelola dari dashboard.
 * Tabel satu baris (id=1); halaman /app-version memperbarui baris ini.
 */
class CreateAppVersion extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'latest_version' => ['type' => 'VARCHAR', 'constraint' => 20],
            'latest_version_code' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'minimum_version_code' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'store_url' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'message' => ['type' => 'TEXT', 'null' => true],
            'updated_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('app_version', true);

        if ($this->db->table('app_version')->countAllResults() === 0) {
            $now = date('Y-m-d H:i:s');
            $this->db->table('app_version')->insert([
                'id' => 1,
                'latest_version' => '2.0.0',
                'latest_version_code' => 17,
                'minimum_version_code' => 10,
                'store_url' => 'https://play.google.com/store/apps/details?id=com.dishubkotabogor.sispargo',
                'message' => 'SISPARGO versi terbaru tersedia. Perbarui aplikasi untuk mendapatkan fitur dan perbaikan terbaru.',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down()
    {
        $this->forge->dropTable('app_version', true);
    }
}
