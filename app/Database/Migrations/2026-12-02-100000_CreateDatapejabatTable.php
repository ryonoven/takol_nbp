<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Data Pejabat Eksekutif (laporan tahunan) — satu baris per pejabat, per BPR + periode tahunan.
 * Persetujuan Direktur Utama berlaku untuk seluruh baris periode.
 */
class CreateDatapejabatTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'user_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'kodebpr' => ['type' => 'VARCHAR', 'constraint' => 20],
            'periode_id' => ['type' => 'INT', 'unsigned' => true],
            'urutan' => ['type' => 'SMALLINT', 'unsigned' => true, 'default' => 0],
            'foto' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'nama' => ['type' => 'VARCHAR', 'constraint' => 150],
            'alamat' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'nik' => ['type' => 'VARCHAR', 'constraint' => 25, 'null' => true],
            'jabatan' => ['type' => 'VARCHAR', 'constraint' => 150],
            'tglmulai' => ['type' => 'DATE', 'null' => true],
            'nosurat' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'tglsurat' => ['type' => 'DATE', 'null' => true],
            'is_approved' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'approved_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'approved_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['kodebpr', 'periode_id', 'urutan'], false, false, 'idx_datapejabat_bpr_periode');
        $this->forge->createTable('datapejabat', true);
    }

    public function down()
    {
        $this->forge->dropTable('datapejabat', true);
    }
}
