<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Jaringan Kantor (Informasi BPR): daftar Kantor Cabang & Kantor Kas + flag "tidak memiliki" di infobpr. */
class CreateInfobprKantorTable extends Migration
{
    public function up()
    {                                                                                                     
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'kodebpr' => ['type' => 'VARCHAR', 'constraint' => 10],
            'jenis' => ['type' => 'ENUM', 'constraint' => ['cabang', 'kas']],
            'nama' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'alamat' => ['type' => 'VARCHAR', 'constraint' => 250],
            'telepon' => ['type' => 'VARCHAR', 'constraint' => 50],
            'urutan' => ['type' => 'SMALLINT', 'unsigned' => true, 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['kodebpr', 'jenis', 'urutan'], false, false, 'idx_infobpr_kantor_bpr');
        $this->forge->createTable('infobpr_kantor', true);

        if (!$this->db->fieldExists('tanpa_cabang', 'infobpr')) {
            $this->forge->addColumn('infobpr', [
                'tanpa_cabang' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'tanpa_kas' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            ]);
        }
    }

    public function down()
    {
        $this->forge->dropTable('infobpr_kantor', true);
        if ($this->db->fieldExists('tanpa_cabang', 'infobpr')) {
            $this->forge->dropColumn('infobpr', ['tanpa_cabang', 'tanpa_kas']);
        }
    }
}
