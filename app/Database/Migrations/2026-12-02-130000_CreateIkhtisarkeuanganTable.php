<?php

namespace App\Database\Migrations;

use App\Models\M_ikhtisarkeuangan;
use CodeIgniter\Database\Migration;

/**
 * Ikhtisar Data Keuangan Penting (laporan tahunan, A.03.02) — satu baris per BPR + periode tahunan.
 * Kolom pos n{sandi} (rupiah penuh, boleh negatif untuk laba/rugi), mengikuti M_ikhtisarkeuangan::ITEMS.
 */
class CreateIkhtisarkeuanganTable extends Migration
{
    public function up()
    {
        $fields = [
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'user_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'kodebpr' => ['type' => 'VARCHAR', 'constraint' => 20],
            'periode_id' => ['type' => 'INT', 'unsigned' => true],
        ];
        foreach (M_ikhtisarkeuangan::itemFields() as $f) {
            $fields[$f] = ['type' => 'DECIMAL', 'constraint' => '20,0', 'null' => true];
        }
        $fields += [
            'tampilkanlain' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'poslain' => ['type' => 'TEXT', 'null' => true],
            'penjelasan' => ['type' => 'TEXT', 'null' => true],
            'is_approved' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'approved_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'approved_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ];
        $this->forge->addField($fields);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['kodebpr', 'periode_id'], 'uq_ikhtisarkeuangan_bpr_periode');
        $this->forge->createTable('ikhtisarkeuangan', true);
    }

    public function down()
    {
        $this->forge->dropTable('ikhtisarkeuangan', true);
    }
}
