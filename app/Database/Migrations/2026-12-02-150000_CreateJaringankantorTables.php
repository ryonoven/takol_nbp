<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * - jaringankantor   : Jumlah, Jenis, dan Lokasi Kantor (laporan tahunan, A.05.05) — satu baris per kantor.
 * - tahunan_catatan  : "Penjelasan Lebih Lanjut" per halaman daftar laporan tahunan (BPR + periode + halaman).
 */
class CreateJaringankantorTables extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'user_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'kodebpr' => ['type' => 'VARCHAR', 'constraint' => 20],
            'periode_id' => ['type' => 'INT', 'unsigned' => true],
            'urutan' => ['type' => 'SMALLINT', 'unsigned' => true, 'default' => 0],
            'jeniskantor' => ['type' => 'VARCHAR', 'constraint' => 30],
            'sandikantor' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'nama' => ['type' => 'VARCHAR', 'constraint' => 150],
            'alamat' => ['type' => 'VARCHAR', 'constraint' => 500],
            'desa' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'kabkota' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'kodepos' => ['type' => 'CHAR', 'constraint' => 5, 'null' => true],
            'pimpinan' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'telepon' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'jumlahkas' => ['type' => 'SMALLINT', 'unsigned' => true, 'null' => true],
            'is_approved' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'approved_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'approved_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['kodebpr', 'periode_id', 'urutan'], false, false, 'idx_jaringankantor_bpr_periode');
        $this->forge->createTable('jaringankantor', true);

        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'user_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'kodebpr' => ['type' => 'VARCHAR', 'constraint' => 20],
            'periode_id' => ['type' => 'INT', 'unsigned' => true],
            'halaman' => ['type' => 'VARCHAR', 'constraint' => 40],
            'teks' => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['kodebpr', 'periode_id', 'halaman'], 'uq_tahunan_catatan');
        $this->forge->createTable('tahunan_catatan', true);
    }

    public function down()
    {
        $this->forge->dropTable('tahunan_catatan', true);
        $this->forge->dropTable('jaringankantor', true);
    }
}
