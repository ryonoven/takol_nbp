<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Laporan Berkelanjutan (bukan RAKB) — satu baris per BPR + periode tahunan (lihat M_laporanberkelanjutan). */
class CreateLaporanberkelanjutanTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'user_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'kodebpr' => ['type' => 'VARCHAR', 'constraint' => 20],
            'periode_id' => ['type' => 'INT', 'unsigned' => true],
            'strategi' => ['type' => 'TEXT', 'null' => true],
            'ekonomi' => ['type' => 'TEXT', 'null' => true],
            'sosial' => ['type' => 'TEXT', 'null' => true],
            'lingkungan' => ['type' => 'TEXT', 'null' => true],
            'lingkungan_ket' => ['type' => 'TEXT', 'null' => true],
            'visi' => ['type' => 'TEXT', 'null' => true],
            'misi' => ['type' => 'TEXT', 'null' => true],
            'nilai_budaya' => ['type' => 'TEXT', 'null' => true],
            'kantor_cabang' => ['type' => 'SMALLINT', 'unsigned' => true, 'null' => true],
            'kantor_kas' => ['type' => 'SMALLINT', 'unsigned' => true, 'null' => true],
            'skala' => ['type' => 'TEXT', 'null' => true],
            'karyawan_ket' => ['type' => 'TEXT', 'null' => true],
            'kar_gender' => ['type' => 'TEXT', 'null' => true],
            'kar_pendidikan' => ['type' => 'TEXT', 'null' => true],
            'kar_status' => ['type' => 'TEXT', 'null' => true],
            'saham' => ['type' => 'TEXT', 'null' => true],
            'produk' => ['type' => 'MEDIUMTEXT', 'null' => true],
            'asosiasi' => ['type' => 'TEXT', 'null' => true],
            'perubahan' => ['type' => 'TEXT', 'null' => true],
            'kebijakan' => ['type' => 'TEXT', 'null' => true],
            'penerapan' => ['type' => 'TEXT', 'null' => true],
            'target' => ['type' => 'MEDIUMTEXT', 'null' => true],
            'tk_pengantar' => ['type' => 'TEXT', 'null' => true],
            'tk_ketua' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'tk_anggota' => ['type' => 'TEXT', 'null' => true],
            'tk_tugas' => ['type' => 'TEXT', 'null' => true],
            'kb_ket' => ['type' => 'TEXT', 'null' => true],
            'kb_tabel' => ['type' => 'MEDIUMTEXT', 'null' => true],
            'ke_keuangan' => ['type' => 'TEXT', 'null' => true],
            'ke_rasio' => ['type' => 'TEXT', 'null' => true],
            'ks_kinerja' => ['type' => 'MEDIUMTEXT', 'null' => true],
            'ttd_tempat' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'ttd_tanggal' => ['type' => 'DATE', 'null' => true],
            'ttd_dirut' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'ttd_direktur' => ['type' => 'TEXT', 'null' => true],
            'ttd_komut' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'ttd_komisaris' => ['type' => 'TEXT', 'null' => true],
            'lampiran_pdf' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'is_approved' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'approved_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'approved_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['kodebpr', 'periode_id'], 'uq_laporanberkelanjutan_bpr_periode');
        $this->forge->createTable('laporanberkelanjutan', true);
    }

    public function down()
    {
        $this->forge->dropTable('laporanberkelanjutan', true);
    }
}
