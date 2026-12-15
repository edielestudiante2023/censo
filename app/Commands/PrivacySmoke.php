<?php

namespace App\Commands;

use App\Libraries\CensusPrivacy;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Config as DatabaseConfig;

/** Creates synthetic fixtures in a NEW loopback-only database; never copies live records. */
final class PrivacySmoke extends BaseCommand
{
    protected $group = 'Tests';
    protected $name = 'privacy:smoke';
    protected $description = 'Prepara o verifica una base local aislada para pruebas HTTP de privacidad.';

    public function run(array $params)
    {
        $source = db_connect();
        if (! in_array($source->hostname, ['localhost', '127.0.0.1', '::1'], true)) {
            CLI::error('Solo se permite loopback.'); return EXIT_ERROR;
        }
        $stateFile = ROOTPATH . 'build/privacy-smoke.json';
        if (($params[0] ?? '') === 'prepare') {
            $name = 'censo_privacy_smoke_' . date('YmdHis');
            $source->query('CREATE DATABASE `' . $name . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');
            foreach ($source->listTables() as $table) {
                $source->query('CREATE TABLE `' . $name . '`.`' . $table . '` LIKE `' . $source->getDatabase() . '`.`' . $table . '`');
            }
            $config = config('Database')->default;
            $config['database'] = $name;
            $db = DatabaseConfig::connect($config, false);
            foreach ([1, 2] as $id) {
                $db->table('clientes')->insert(['id' => $id, 'nombre_tercero' => 'Prueba ficticia ' . $id,
                    'slug' => 'privacy-smoke-' . $id, 'documento' => '900000000', 'direccion' => 'Direccion ficticia',
                    'ciudad' => 'Bogota', 'telefono' => '6010000000', 'email' => 'privacy@example.invalid',
                    'tipo_conjunto' => 'casas', 'activo' => 1]);
                $db->table('inmuebles')->insert(['id' => $id, 'cliente_id' => $id, 'tipo' => 'casa', 'identificador' => 'Prueba ' . $id]);
                $policy = '<article><h1>Politica de prueba ficticia</h1><p>Uso exclusivo para validar el censo. Conservacion: 24 meses desde el retiro, salvo deber legal documentado. Contacto: privacy@example.invalid.</p></article>';
                $db->table('dp_documentos')->insert(['cliente_id' => $id, 'tipo' => 'politica', 'codigo' => 'DP-POLI',
                    'titulo' => 'Politica ficticia', 'version' => 1, 'estado' => 'publicado',
                    'contenido_html' => $policy, 'hash_sha256' => hash('sha256', $policy)]);
                foreach (['poblacional', 'mascotas'] as $instrument) {
                    $db->table('cliente_instrumentos')->insert(['cliente_id' => $id, 'instrumento' => $instrument === 'poblacional' ? 'censo_poblacional' : 'censo_mascotas', 'estado' => 'habilitado']);
                    $db->table('qr_codes')->insert(['cliente_id' => $id, 'tipo_instrumento' => $instrument, 'anio' => 2026,
                        'token' => 'smoke-' . $instrument . '-' . $id, 'titulo' => 'Prueba ficticia', 'activo' => 1]);
                }
            }
            $db->table('tipos_mascota')->insert(['id' => 1, 'nombre' => 'Perro', 'activo' => 1]);
            file_put_contents($stateFile, json_encode(['database' => $name]));
            $router = '<?php ' . "\n";
            foreach (['database.default.database' => $name, 'app.baseURL' => 'http://127.0.0.1:8098/',
                'email.SMTPPass' => 'disabled-local-smoke', 'openai.apiKey' => 'disabled-local-smoke'] as $key => $value) {
                $router .= 'putenv(' . var_export($key . '=' . $value, true) . '); $_ENV[' . var_export($key, true) . '] = $_SERVER[' . var_export($key, true) . '] = ' . var_export($value, true) . ';' . "\n";
            }
            $router .= 'require ' . var_export(FCPATH . 'index.php', true) . ';';
            file_put_contents(ROOTPATH . 'build/privacy-smoke-router.php', $router);
            CLI::write('Base aislada y rutas ficticias preparadas. Ningun registro copiado.');
            return EXIT_SUCCESS;
        }
        $state = json_decode((string) file_get_contents($stateFile), true);
        if (! preg_match('/^censo_privacy_smoke_\d{14}$/', $state['database'] ?? '')) { return EXIT_ERROR; }
        $config = config('Database')->default;
        $config['database'] = $state['database'];
        $db = DatabaseConfig::connect($config, false);
        $ok = true;
        foreach (['censos_poblacionales', 'censos_mascotas'] as $table) {
            $rows = $db->table($table)->get()->getResultArray();
            $valid = count($rows) === 1 && CensusPrivacy::verifiedEvidence($rows[0]) !== null;
            if ($table === 'censos_poblacionales' && $valid) {
                $valid = $rows[0]['discapacidad_descripcion'] === null && $rows[0]['observaciones'] === null
                    && $db->table('censo_residentes')->where('es_menor', 1)->countAllResults() === 0
                    && $db->table('censo_residentes')->countAllResults() === 1;
            }
            CLI::write(($valid ? 'OK ' : 'FALLO ') . $table . ': una respuesta, evidencia integra y minimizacion.');
            $ok = $ok && $valid;
        }
        return $ok ? EXIT_SUCCESS : EXIT_ERROR;
    }
}
