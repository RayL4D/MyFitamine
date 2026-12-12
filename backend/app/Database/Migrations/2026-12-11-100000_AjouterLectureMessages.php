<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Messages non lus : chaque participation retient le dernier message lu.
 * Les messages plus récents (écrits par les autres) sont comptés comme non lus.
 */
class AjouterLectureMessages extends Migration
{
    public function up()
    {
        $this->forge->addColumn('participations', [
            'dernier_lu_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'comment' => 'Dernier message lu (null : aucun)'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('participations', 'dernier_lu_id');
    }
}
