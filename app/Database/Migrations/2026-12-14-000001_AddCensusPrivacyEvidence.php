<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class AddCensusPrivacyEvidence extends Migration
{
    public function up(): void
    {
        foreach (['censos_poblacionales', 'censos_mascotas'] as $table) {
            $fields = [];
            if (! $this->db->fieldExists('privacidad_evidencia_json', $table)) {
                $fields['privacidad_evidencia_json'] = ['type' => 'LONGTEXT', 'null' => true];
            }
            if (! $this->db->fieldExists('privacidad_evidencia_hash', $table)) {
                $fields['privacidad_evidencia_hash'] = ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true];
            }
            if ($fields !== []) { $this->forge->addColumn($table, $fields); }
        }
    }

    public function down(): void
    {
        // Rolling back application code leaves nullable columns and evidence intact.
        // Deliberately never erase accepted legal evidence in a rollback.
    }
}
