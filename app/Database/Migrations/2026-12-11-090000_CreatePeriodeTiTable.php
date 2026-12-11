<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Periode Laporan Penyelenggaraan Teknologi Informasi oleh BPR dan BPRS (lihat M_periodeti). */
class CreatePeriodeTiTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'auto_increment' => true],
            'user_id' => ['type' => 'INT', 'unsigned' => true],
            'kodebpr' => ['type' => 'VARCHAR', 'constraint' => 10],
            'tahun' => ['type' => 'YEAR'],
            'jenispelaporan' => ['type' => 'VARCHAR', 'constraint' => 2],
            'kategori' => ['type' => 'ENUM', 'constraint' => ['R', 'K'], 'default' => 'R'],
            'modalinti' => ['type' => 'BIGINT'],
            'totalaset' => ['type' => 'BIGINT'],
            'nomorsurat' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => ''],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['kodebpr', 'tahun'], 'uq_periode_ti_bpr_tahun');
        $this->forge->addKey('user_id', false, false, 'idx_periode_ti_user');
        $this->forge->createTable('periode_ti', true);
    }

    public function down()
    {
        $this->forge->dropTable('periode_ti', true);
    }
}
