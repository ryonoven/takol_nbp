<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Kepemilikan / pemegang saham BPR (laporan tahunan, A.02.00) — satu baris per pemilik, per BPR + periode tahunan.
 * Persetujuan Direktur Utama berlaku untuk seluruh baris periode.
 */
class CreateKepemilikanTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'user_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'kodebpr' => ['type' => 'VARCHAR', 'constraint' => 20],
            'periode_id' => ['type' => 'INT', 'unsigned' => true],
            'urutan' => ['type' => 'SMALLINT', 'unsigned' => true, 'default' => 0],
            'nama' => ['type' => 'VARCHAR', 'constraint' => 255],
            'alamat' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'jenispemilik' => ['type' => 'VARCHAR', 'constraint' => 30],
            'statuspemegang' => ['type' => 'VARCHAR', 'constraint' => 60],
            'nominal' => ['type' => 'DECIMAL', 'constraint' => '20,0', 'null' => true],
            'persentase' => ['type' => 'DECIMAL', 'constraint' => '7,4', 'null' => true],
            'is_approved' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'approved_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'approved_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['kodebpr', 'periode_id', 'urutan'], false, false, 'idx_kepemilikan_bpr_periode');
        $this->forge->createTable('kepemilikan', true);
    }

    public function down()
    {
        $this->forge->dropTable('kepemilikan', true);
    }
}
