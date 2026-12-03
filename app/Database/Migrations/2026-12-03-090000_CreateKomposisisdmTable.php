<?php

namespace App\Database\Migrations;

use App\Models\M_komposisisdm;
use CodeIgniter\Database\Migration;

/**
 * Komposisi Sumber Daya Manusia (laporan tahunan, A.05.07.1) — satu baris per BPR + periode tahunan.
 * Kolom jumlah pegawai mengikuti M_komposisisdm::GROUPS.
 */
class CreateKomposisisdmTable extends Migration
{
    public function up()
    {
        $fields = [
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'user_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'kodebpr' => ['type' => 'VARCHAR', 'constraint' => 20],
            'periode_id' => ['type' => 'INT', 'unsigned' => true],
        ];
        foreach (M_komposisisdm::countFields() as $f) {
            $fields[$f] = ['type' => 'MEDIUMINT', 'unsigned' => true, 'null' => true];
        }
        $fields += [
            'is_approved' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'approved_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'approved_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ];
        $this->forge->addField($fields);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['kodebpr', 'periode_id'], 'uq_komposisisdm_bpr_periode');
        $this->forge->createTable('komposisisdm', true);
    }

    public function down()
    {
        $this->forge->dropTable('komposisisdm', true);
    }
}
