<?php

use App\Libraries\ApartmentGenerator;
use CodeIgniter\Test\CIUnitTestCase;

final class ApartmentGeneratorTest extends CIUnitTestCase
{
    public function testPlanStartsFloorNumberingAtGivenFloor(): void
    {
        $units = ApartmentGenerator::plan(3, 8, 8, 1); // Senderos del Laurel

        $this->assertCount(64, $units);
        $ids = array_column($units, 'identificador');
        $this->assertSame('301', $ids[0]);
        $this->assertSame('1008', end($ids));
        $this->assertContains('308', $ids);
        $this->assertContains('1001', $ids);
        $this->assertNotContains('101', $ids, 'No debe numerar como si arrancara en el piso 1.');

        $byId = array_column($units, 'piso', 'identificador');
        $this->assertSame(3, $byId['301']);
        $this->assertSame(10, $byId['1008']);
    }

    public function testPlanRemainsBackwardCompatibleWhenStartingAtFloorOne(): void
    {
        $units = ApartmentGenerator::plan(1, 5, 4, 1);

        $this->assertCount(20, $units);
        $ids = array_column($units, 'identificador');
        $this->assertSame('101', $ids[0]);
        $this->assertSame('504', end($ids));
    }

    public function testGenerationPersistsFloorPrefixedUnitsOnMysql(): void
    {
        $db = \Config\Database::connect('default');
        if ($db->DBDriver !== 'MySQLi' || ! $db->tableExists('inmuebles') || ! $db->tableExists('torres')) {
            $this->markTestSkipped('Requiere MariaDB con las tablas de inmuebles/torres.');
        }
        $cliente = $db->table('clientes')->select('id')->limit(1)->get()->getRowArray();
        if (! $cliente) {
            $this->markTestSkipped('No hay clientes locales para la prueba.');
        }
        $clienteId = (int) $cliente['id'];
        $torreName = 'TEST_APTGEN_' . uniqid();

        $db->table('torres')->insert([
            'cliente_id' => $clienteId,
            'nombre'     => $torreName,
            'num_pisos'  => 8,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $torreId = (int) $db->insertID();

        try {
            foreach (ApartmentGenerator::plan(3, 8, 8, 1) as $unit) {
                $db->table('inmuebles')->insert([
                    'cliente_id'    => $clienteId,
                    'torre_id'      => $torreId,
                    'tipo'          => 'apartamento',
                    'identificador' => $unit['identificador'],
                    'piso'          => $unit['piso'],
                    'created_at'    => date('Y-m-d H:i:s'),
                    'updated_at'    => date('Y-m-d H:i:s'),
                ]);
            }

            $rows = $db->table('inmuebles')->where('torre_id', $torreId)->get()->getResultArray();
            $ids  = array_column($rows, 'identificador');

            $this->assertCount(64, $rows);
            $this->assertContains('301', $ids);
            $this->assertContains('1008', $ids);
            $this->assertNotContains('101', $ids);

            $piso = array_column($rows, 'piso', 'identificador');
            $this->assertSame(3, (int) $piso['301']);
            $this->assertSame(10, (int) $piso['1008']);
        } finally {
            $db->table('inmuebles')->where('torre_id', $torreId)->delete();
            $db->table('torres')->where('id', $torreId)->delete();
        }
    }
}
