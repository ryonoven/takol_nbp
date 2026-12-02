<?php

namespace App\Database\Migrations;

use App\Models\M_kualitasaset;
use CodeIgniter\Database\Migration;

/**
 * Kualitas Aset Produktif & Rasio Keuangan (laporan tahunan) — satu baris per BPR + periode tahunan.
 * Kolom sel aset {baris}_{kolom} (rupiah penuh) dan rasio r{sandi} (%), mengikuti M_kualitasaset.
 */
class CreateKualitasasetTable extends Migration
{
    public function up()
    {
        $fields = [
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'user_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'kodebpr' => ['type' => 'VARCHAR', 'constraint' => 20],
            'periode_id' => ['type' => 'INT', 'unsigned' => true],
        ];
        foreach (M_kualitasaset::assetFields() as $f) {
            $fields[$f] = ['type' => 'DECIMAL', 'constraint' => '20,0', 'null' => true];
        }
        foreach (M_kualitasaset::ratioFields() as $f) {
            $fields[$f] = ['type' => 'DECIMAL', 'constraint' => '9,2', 'null' => true];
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
        $this->forge->addUniqueKey(['kodebpr', 'periode_id'], 'uq_kualitasaset_bpr_periode');
        $this->forge->createTable('kualitasaset', true);
    }

    public function down()
    {
        $this->forge->dropTable('kualitasaset', true);
    }
}
