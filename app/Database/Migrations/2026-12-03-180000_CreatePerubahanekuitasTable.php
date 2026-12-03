<?php

namespace App\Database\Migrations;

use App\Models\M_perubahanekuitas;
use CodeIgniter\Database\Migration;

/**
 * Laporan Perubahan Ekuitas (laporan tahunan, B.04.00) — satu baris per BPR + periode tahunan.
 * Kolom {komponen}_{sandi} (matriks saldo/perubahan × komponen ekuitas), rupiah penuh, boleh negatif;
 * mengikuti M_perubahanekuitas::COLS & ::rows().
 */
class CreatePerubahanekuitasTable extends Migration
{
    public function up()
    {
        $fields = [
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'user_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'kodebpr' => ['type' => 'VARCHAR', 'constraint' => 20],
            'periode_id' => ['type' => 'INT', 'unsigned' => true],
        ];
        foreach (M_perubahanekuitas::valueFields() as $f) {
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
        $this->forge->addUniqueKey(['kodebpr', 'periode_id'], 'uq_perubahanekuitas_bpr_periode');
        $this->forge->createTable('perubahanekuitas', true);
    }

    public function down()
    {
        $this->forge->dropTable('perubahanekuitas', true);
    }
}
