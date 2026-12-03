<?php

namespace App\Database\Migrations;

use App\Models\M_posisikeuangan;
use CodeIgniter\Database\Migration;

/**
 * Laporan Posisi Keuangan (laporan tahunan, B.01.00) — satu baris per BPR + periode tahunan.
 * Kolom c{sandi} (posisi tahun laporan) dan p{sandi} (tahun sebelumnya), rupiah penuh, boleh negatif;
 * mengikuti M_posisikeuangan::SECTIONS.
 */
class CreatePosisikeuanganTable extends Migration
{
    public function up()
    {
        $fields = [
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'user_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'kodebpr' => ['type' => 'VARCHAR', 'constraint' => 20],
            'periode_id' => ['type' => 'INT', 'unsigned' => true],
        ];
        foreach (M_posisikeuangan::valueFields() as $f) {
            $fields[$f] = ['type' => 'DECIMAL', 'constraint' => '20,0', 'null' => true];
        }
        $fields += [
            'penjelasan' => ['type' => 'TEXT', 'null' => true],
            'is_approved' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'approved_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'approved_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ];
        $this->forge->addField($fields);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['kodebpr', 'periode_id'], 'uq_posisikeuangan_bpr_periode');
        $this->forge->createTable('posisikeuangan', true);
    }

    public function down()
    {
        $this->forge->dropTable('posisikeuangan', true);
    }
}
