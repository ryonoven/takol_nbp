<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Penilaian Maturitas Keamanan Siber (lihat App\Libraries\MaturitasSiber). periode_id = periode_ti.id */
class CreateMaturitassiberTables extends Migration
{
    public function up()
    {
        // Master kertas kerja (diubah Admin). Data awal 60 parameter: sql_maturitas_siber_hostinger.sql
        $this->forge->addField([
            'no' => ['type' => 'TINYINT', 'unsigned' => true],
            'nama' => ['type' => 'VARCHAR', 'constraint' => 100],
            'bobot' => ['type' => 'DECIMAL', 'constraint' => '5,4', 'default' => 0],
            'updated_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('no', true);
        $this->forge->createTable('maturitassiber_domain', true);

        $this->forge->addField([
            'no' => ['type' => 'SMALLINT', 'unsigned' => true],
            'domain_no' => ['type' => 'TINYINT', 'unsigned' => true],
            'urutan' => ['type' => 'SMALLINT', 'unsigned' => true, 'default' => 0],
            'sub_domain' => ['type' => 'VARCHAR', 'constraint' => 150, 'default' => ''],
            'parameter' => ['type' => 'TEXT'],
            'k1' => ['type' => 'TEXT'], 'k2' => ['type' => 'TEXT'], 'k3' => ['type' => 'TEXT'], 'k4' => ['type' => 'TEXT'], 'k5' => ['type' => 'TEXT'],
            'aktif' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'updated_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('no', true);
        $this->forge->addKey(['domain_no', 'aktif', 'urutan'], false, false, 'idx_maturitassiber_param_domain');
        $this->forge->createTable('maturitassiber_param', true);

        // Nilai per parameter
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'kodebpr' => ['type' => 'VARCHAR', 'constraint' => 20],
            'periode_id' => ['type' => 'INT', 'unsigned' => true],
            'param_no' => ['type' => 'SMALLINT', 'unsigned' => true],
            'nilai' => ['type' => 'TINYINT', 'unsigned' => true, 'default' => 0],
            'keterangan' => ['type' => 'TEXT', 'null' => true],
            'user_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'fullname' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['kodebpr', 'periode_id', 'param_no'], 'uq_maturitassiber_bpr_periode_param');
        $this->forge->createTable('maturitassiber', true);

        // Persetujuan Direktur Utama per domain (baris ada = domain disetujui)
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'kodebpr' => ['type' => 'VARCHAR', 'constraint' => 20],
            'periode_id' => ['type' => 'INT', 'unsigned' => true],
            'domain_no' => ['type' => 'TINYINT', 'unsigned' => true],
            'approved_by' => ['type' => 'INT', 'unsigned' => true],
            'approved_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['kodebpr', 'periode_id', 'domain_no'], 'uq_maturitassiber_approval');
        $this->forge->createTable('maturitassiber_ttd', 'maturitassiber_approval', true);

        // Lembar Persetujuan & Penandatanganan (penandatangan = JSON [[nama, jabatan], ...])
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'kodebpr' => ['type' => 'VARCHAR', 'constraint' => 20],
            'periode_id' => ['type' => 'INT', 'unsigned' => true],
            'tempat' => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => ''],
            'tanggal' => ['type' => 'DATE', 'null' => true],
            'penandatangan' => ['type' => 'TEXT', 'null' => true],
            'updated_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['kodebpr', 'periode_id'], 'uq_maturitassiber_ttd');
        $this->forge->createTable('maturitassiber_ttd', true);

        // Komentar per parameter
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'kodebpr' => ['type' => 'VARCHAR', 'constraint' => 20],
            'periode_id' => ['type' => 'INT', 'unsigned' => true],
            'param_no' => ['type' => 'SMALLINT', 'unsigned' => true],
            'user_id' => ['type' => 'INT', 'unsigned' => true],
            'fullname' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'komentar' => ['type' => 'TEXT'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['kodebpr', 'periode_id', 'param_no'], false, false, 'idx_maturitassiber_komentar_scope');
        $this->forge->createTable('maturitassiber_komentar', true);

        // Status baca komentar
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'comment_id' => ['type' => 'INT', 'unsigned' => true],
            'user_id' => ['type' => 'INT', 'unsigned' => true],
            'read_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['comment_id', 'user_id'], 'uq_maturitassiber_reads');
        $this->forge->createTable('maturitassiber_reads', true);
    }

    public function down()
    {
        foreach (['maturitassiber_reads', 'maturitassiber_komentar', 'maturitassiber_ttd', 'maturitassiber_approval', 'maturitassiber', 'maturitassiber_param', 'maturitassiber_domain'] as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
