<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Rol de solo consulta para guardas de vigilancia y porteria: ven el avance de
 * autorizaciones por unidad habitacional, sin datos de los titulares.
 */
class AddVigilanciaRole extends Migration
{
    public function up()
    {
        $exists = $this->db->table('roles')->where('nombre', 'vigilancia')->countAllResults();
        if ($exists > 0) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('roles')->insert([
            'nombre' => 'vigilancia',
            'descripcion' => 'Vigilancia y porteria: avance de autorizaciones por unidad',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down()
    {
        $role = $this->db->table('roles')->where('nombre', 'vigilancia')->get()->getRowArray();
        if (! $role) {
            return;
        }
        if ($this->db->table('usuarios')->where('rol_id', $role['id'])->countAllResults() > 0) {
            throw new \RuntimeException('Existen usuarios con rol vigilancia; reasignelos antes de revertir.');
        }
        $this->db->table('roles')->where('id', $role['id'])->delete();
    }
}
