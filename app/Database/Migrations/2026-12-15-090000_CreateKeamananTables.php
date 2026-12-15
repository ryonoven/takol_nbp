<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Panel Keamanan Admin (lihat App\Libraries\Keamanan). Hosting: sql_keamanan_hostinger.sql */
class CreateKeamananTables extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'token' => ['type' => 'VARCHAR', 'constraint' => 64],
            'session_id' => ['type' => 'VARCHAR', 'constraint' => 128, 'default' => ''],
            'user_id' => ['type' => 'INT', 'unsigned' => true],
            'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45, 'default' => ''],
            'user_agent' => ['type' => 'VARCHAR', 'constraint' => 255, 'default' => ''],
            'last_url' => ['type' => 'VARCHAR', 'constraint' => 255, 'default' => ''],
            'first_seen' => ['type' => 'DATETIME'],
            'last_seen' => ['type' => 'DATETIME'],
            'ended_at' => ['type' => 'DATETIME', 'null' => true],
            'revoked' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'revoked_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('token', 'uq_keamanan_sesi_token');
        $this->forge->addKey('last_seen', false, false, 'idx_keamanan_sesi_seen');
        $this->forge->addKey('user_id', false, false, 'idx_keamanan_sesi_user');
        $this->forge->createTable('keamanan_sesi', true);

        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45],
            'alasan' => ['type' => 'VARCHAR', 'constraint' => 255, 'default' => ''],
            'blocked_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
            'expires_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('ip_address', 'uq_keamanan_ip_blokir_ip');
        $this->forge->createTable('keamanan_ip_blokir', true);

        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'user_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'aksi' => ['type' => 'VARCHAR', 'constraint' => 50],
            'target' => ['type' => 'VARCHAR', 'constraint' => 255, 'default' => ''],
            'detail' => ['type' => 'VARCHAR', 'constraint' => 500, 'default' => ''],
            'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45, 'default' => ''],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('created_at', false, false, 'idx_keamanan_audit_created');
        $this->forge->createTable('keamanan_audit', true);

        // Indeks tabel Myth Auth untuk log & deteksi percobaan gagal
        $db = $this->db;
        $have = array_column($db->query('SHOW INDEX FROM auth_logins')->getResultArray(), 'Key_name');
        if (!in_array('idx_auth_logins_date', $have, true)) {
            $db->query('ALTER TABLE `auth_logins` ADD INDEX `idx_auth_logins_date` (`date`)');
        }
        if (!in_array('idx_auth_logins_ip_date', $have, true)) {
            $db->query('ALTER TABLE `auth_logins` ADD INDEX `idx_auth_logins_ip_date` (`ip_address`(45), `date`)');
        }
    }

    public function down()
    {
        foreach (['keamanan_audit', 'keamanan_ip_blokir', 'keamanan_sesi'] as $t) {
            $this->forge->dropTable($t, true);
        }
        foreach (['idx_auth_logins_date', 'idx_auth_logins_ip_date'] as $i) {
            $this->db->query("ALTER TABLE `auth_logins` DROP INDEX `{$i}`");
        }
    }
}
