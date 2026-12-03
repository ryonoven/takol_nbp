<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Cover PDF laporan tahunan — satu baris per BPR + periode tahunan (lihat M_tahunancover). */
class CreateTahunancoverTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'user_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'kodebpr' => ['type' => 'VARCHAR', 'constraint' => 20],
            'periode_id' => ['type' => 'INT', 'unsigned' => true],
            'cover' => ['type' => 'VARCHAR', 'constraint' => 120],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['kodebpr', 'periode_id'], 'uq_tahunancover_bpr_periode');
        $this->forge->addKey(['kodebpr', 'cover'], false, false, 'idx_tahunancover_cover');
        $this->forge->createTable('tahunancover', true);
    }

    public function down()
    {
        $this->forge->dropTable('tahunancover', true);
    }
}
