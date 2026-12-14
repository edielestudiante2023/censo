<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Plan de implementacion del programa de datos personales por cliente.
 * El catalogo de hitos vive en App\Libraries\PrivacyImplementationPlan; aqui solo
 * se guarda el estado por cliente: fechas comprometidas, cumplimiento y evidencia.
 */
class CreatePrivacyImplementationPlan extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'cliente_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'fecha_inicio' => ['type' => 'DATE', 'null' => true],
            'meta_cobertura' => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 80],
            'actualizado_por' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('cliente_id');
        $this->forge->addForeignKey('cliente_id', 'clientes', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('dp_planes_implementacion', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'cliente_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'codigo' => ['type' => 'VARCHAR', 'constraint' => 60],
            'fecha_compromiso' => ['type' => 'DATE', 'null' => true],
            'logrado_at' => ['type' => 'DATETIME', 'null' => true],
            'completado_at' => ['type' => 'DATETIME', 'null' => true],
            'completado_por' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'evidencia' => ['type' => 'TEXT', 'null' => true],
            'nota' => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['cliente_id', 'codigo']);
        $this->forge->addKey(['cliente_id', 'fecha_compromiso']);
        $this->forge->addForeignKey('cliente_id', 'clientes', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('dp_plan_hitos', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        $this->forge->dropTable('dp_plan_hitos', true);
        $this->forge->dropTable('dp_planes_implementacion', true);
    }
}
