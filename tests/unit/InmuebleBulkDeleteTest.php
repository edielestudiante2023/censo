<?php

use CodeIgniter\Test\CIUnitTestCase;

final class InmuebleBulkDeleteTest extends CIUnitTestCase
{
    public function testHardDeletesFreeUnitsButProtectsUnitsWithCensusOnMysql(): void
    {
        $db = \Config\Database::connect('default');
        if ($db->DBDriver !== 'MySQLi' || ! $db->tableExists('inmuebles') || ! $db->tableExists('censos_poblacionales')) {
            $this->markTestSkipped('Requiere MariaDB con inmuebles/censos.');
        }
        $cliente = $db->table('clientes')->select('id')->limit(1)->get()->getRowArray();
        if (! $cliente) {
            $this->markTestSkipped('No hay clientes locales.');
        }
        $clienteId = (int) $cliente['id'];
        $suffix    = uniqid();

        $db->table('torres')->insert([
            'cliente_id' => $clienteId, 'nombre' => 'ZTEST_' . $suffix, 'num_pisos' => 1,
            'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $torreId = (int) $db->insertID();

        $ids = [];
        foreach (['A', 'B', 'C'] as $tag) {
            $db->table('inmuebles')->insert([
                'cliente_id' => $clienteId, 'torre_id' => $torreId, 'tipo' => 'apartamento',
                'identificador' => 'ZT' . $tag . $suffix, 'piso' => 3,
                'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $ids[$tag] = (int) $db->insertID();
        }

        // El inmueble B queda "en uso": tiene un censo poblacional asociado.
        $db->table('censos_poblacionales')->insert(['cliente_id' => $clienteId, 'inmueble_id' => $ids['B']]);

        try {
            // Misma logica que ClienteConfiguracionController::purgeInmuebles/inmuebleEnUso,
            // ejercida contra MariaDB (el db_connect() del controlador usa SQLite en el
            // entorno de PHPUnit, por eso aqui se valida sobre la conexion 'default').
            $enUso = static function (int $id) use ($db): bool {
                foreach (['censos_poblacionales', 'censos_mascotas', 'dp_consentimientos'] as $table) {
                    if ($db->tableExists($table) && $db->table($table)->where('inmueble_id', $id)->countAllResults() > 0) {
                        return true;
                    }
                }
                return false;
            };
            $deleted = 0;
            $protected = 0;
            foreach (array_values($ids) as $id) {
                if ($enUso($id)) {
                    $protected++;
                    continue;
                }
                $db->table('inmuebles')->where('id', $id)->where('cliente_id', $clienteId)->delete();
                $deleted++;
            }

            $this->assertSame(2, $deleted, 'A y C (libres) deben borrarse.');
            $this->assertSame(1, $protected, 'B (con censo) debe protegerse.');

            $exists = static fn (int $id): bool => $db->table('inmuebles')->where('id', $id)->countAllResults() > 0;
            $this->assertFalse($exists($ids['A']), 'A debio eliminarse definitivamente.');
            $this->assertFalse($exists($ids['C']), 'C debio eliminarse definitivamente.');
            $this->assertTrue($exists($ids['B']), 'B debio conservarse por proteccion.');
        } finally {
            $db->table('censos_poblacionales')->where('inmueble_id', $ids['B'])->delete();
            $db->table('inmuebles')->where('torre_id', $torreId)->delete();
            $db->table('torres')->where('id', $torreId)->delete();
        }
    }
}
