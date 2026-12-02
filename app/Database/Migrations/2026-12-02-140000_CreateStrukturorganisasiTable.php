<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Struktur Organisasi (laporan tahunan, A.05.01) — satu baris per BPR + periode tahunan:
 * nama file gambar bagan struktur + penjelasan (HTML terbatas).
 */
class CreateStrukturorganisasiTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'user_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'kodebpr' => ['type' => 'VARCHAR', 'constraint' => 20],
            'periode_id' => ['type' => 'INT', 'unsigned' => true],
            'gambar' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'penjelasan' => ['type' => 'MEDIUMTEXT', 'null' => true],
            'is_approved' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'approved_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'approved_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['kodebpr', 'periode_id'], 'uq_strukturorganisasi_bpr_periode');
        $this->forge->createTable('strukturorganisasi', true);
    }

    public function down()
    {
        $this->forge->dropTable('strukturorganisasi', true);
    }
}
