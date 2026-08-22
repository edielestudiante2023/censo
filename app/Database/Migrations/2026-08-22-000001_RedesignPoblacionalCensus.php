<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Rediseno del censo poblacional: conteos que generan filas (adultos, menores,
 * mascotas, vehiculos), nombre del propietario y telefono del arrendatario, y
 * marca es_menor en los residentes.
 */
class RedesignPoblacionalCensus extends Migration
{
    public function up(): void
    {
        $cols = [];
        $add = function (string $name, array $def) use (&$cols): void {
            if (! $this->db->fieldExists($name, 'censos_poblacionales')) {
                $cols[$name] = $def;
            }
        };
        $add('num_adultos', ['type' => 'INT', 'null' => true, 'after' => 'quien_vive']);
        $add('num_menores', ['type' => 'INT', 'null' => true, 'after' => 'num_adultos']);
        $add('num_mascotas', ['type' => 'INT', 'null' => true, 'after' => 'num_menores']);
        $add('num_vehiculos', ['type' => 'INT', 'null' => true, 'after' => 'num_mascotas']);
        $add('propietario_nombre', ['type' => 'VARCHAR', 'constraint' => 191, 'null' => true, 'after' => 'firmante_nombre']);
        $add('arrendatario_telefono', ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true, 'after' => 'propietario_nombre']);
        if ($cols !== []) {
            $this->forge->addColumn('censos_poblacionales', $cols);
        }

        if (! $this->db->fieldExists('es_menor', 'censo_residentes')) {
            $this->forge->addColumn('censo_residentes', [
                'es_menor' => ['type' => 'TINYINT', 'constraint' => 1, 'null' => true, 'after' => 'edad'],
            ]);
        }
    }

    public function down(): void
    {
        foreach (['num_adultos', 'num_menores', 'num_mascotas', 'num_vehiculos', 'propietario_nombre', 'arrendatario_telefono'] as $c) {
            if ($this->db->fieldExists($c, 'censos_poblacionales')) {
                $this->forge->dropColumn('censos_poblacionales', $c);
            }
        }
        if ($this->db->fieldExists('es_menor', 'censo_residentes')) {
            $this->forge->dropColumn('censo_residentes', 'es_menor');
        }
    }
}
