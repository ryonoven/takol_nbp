<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Cover PDF Laporan Berkelanjutan (pilihan terpisah dari cover Laporan Tahunan). */
class AddCoverLbToTahunancover extends Migration
{
    public function up()
    {
        if (!$this->db->fieldExists('cover_lb', 'tahunancover')) {
            $this->forge->addColumn('tahunancover', ['cover_lb' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true, 'after' => 'cover']]);
        }
    }

    public function down()
    {
        $this->forge->dropColumn('tahunancover', 'cover_lb');
    }
}
