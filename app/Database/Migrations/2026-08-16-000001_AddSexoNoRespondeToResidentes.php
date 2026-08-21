<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Agrega la opcion 'NR' (Prefiero no responder) al campo sexo de los residentes.
 */
class AddSexoNoRespondeToResidentes extends Migration
{
    public function up(): void
    {
        $this->forge->modifyColumn('censo_residentes', [
            'sexo' => ['type' => 'ENUM', 'constraint' => ['M', 'F', 'Otro', 'NR'], 'null' => true],
        ]);
    }

    public function down(): void
    {
        if ($this->db->DBDriver === 'MySQLi') {
            $this->db->query("UPDATE censo_residentes SET sexo = NULL WHERE sexo = 'NR'");
        }
        $this->forge->modifyColumn('censo_residentes', [
            'sexo' => ['type' => 'ENUM', 'constraint' => ['M', 'F', 'Otro'], 'null' => true],
        ]);
    }
}
