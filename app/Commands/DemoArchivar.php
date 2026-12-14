<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\Config as DatabaseConfig;

/**
 * Archiva (borrado suave, igual que "Archivar" del panel) los clientes de demostracion
 * y de pruebas E2E, y desactiva y archiva sus usuarios. Primero LOCAL y, solo si
 * termina OK, PRODUCCION. Es idempotente y reversible (deleted_at).
 */
final class DemoArchivar extends BaseCommand
{
    protected $group = 'Database';
    protected $name = 'demo:archivar';
    protected $description = 'Archiva clientes demo/E2E y sus usuarios en LOCAL y luego en PRODUCCION.';
    protected $usage = 'demo:archivar <archivo-credenciales> production [--dry-run]';
    protected $arguments = [
        'archivo-credenciales' => 'Archivo con host, port, database, username y password de produccion.',
        'production' => 'Confirmacion literal requerida.',
    ];
    protected $options = ['--dry-run' => 'Solo muestra lo que se archivaria, sin cambiar nada.'];

    public function run(array $params)
    {
        $path = $params[0] ?? '';
        if (($params[1] ?? '') !== 'production' || $path === '' || ! is_file($path)) {
            CLI::error('Uso: php spark demo:archivar <archivo-credenciales> production [--dry-run]');
            return EXIT_ERROR;
        }
        $dryRun = array_key_exists('dry-run', CLI::getOptions());

        CLI::write('1/2 LOCAL', 'yellow');
        if (! $this->archive(db_connect(), $dryRun)) {
            CLI::error('LOCAL fallo. Produccion no se toco.');
            return EXIT_ERROR;
        }

        $credentials = $this->credentials($path);
        if (! str_ends_with($credentials['host'], '.ondigitalocean.com') || $credentials['database'] !== 'censo' || (int) $credentials['port'] !== 25060) {
            CLI::error('El destino no coincide con el host, base y puerto de produccion autorizados.');
            return EXIT_ERROR;
        }
        CLI::write('2/2 PRODUCCION (SSL)', 'yellow');
        $remote = DatabaseConfig::connect([
            'DSN' => '', 'hostname' => $credentials['host'], 'username' => $credentials['username'],
            'password' => $credentials['password'], 'database' => $credentials['database'],
            'DBDriver' => 'MySQLi', 'DBPrefix' => '', 'pConnect' => false, 'DBDebug' => true,
            'charset' => 'utf8mb4', 'DBCollat' => 'utf8mb4_general_ci', 'swapPre' => '',
            'encrypt' => ['ssl_verify' => false], 'compress' => false, 'strictOn' => false,
            'failover' => [], 'port' => (int) $credentials['port'], 'numberNative' => false, 'foundRows' => false,
        ], false);
        $remote->initialize();

        if (! $this->archive($remote, $dryRun)) {
            CLI::error('PRODUCCION fallo; la transaccion se revirtio.');
            return EXIT_ERROR;
        }

        return EXIT_SUCCESS;
    }

    /** Clientes objetivo: el conjunto demo del seeder y los creados por las pruebas E2E de imagenes. */
    private function targets(BaseConnection $db): array
    {
        return $db->table('clientes')
            ->select('id, nombre_tercero, documento')
            ->where('deleted_at', null)
            ->groupStart()
                ->where('nombre_tercero', 'Conjunto Residencial Demo')
                ->orGroupStart()
                    ->like('nombre_tercero', 'Demo Imagenes E2E ', 'after')
                    ->like('documento', 'IMG-', 'after')
                ->groupEnd()
            ->groupEnd()
            ->get()->getResultArray();
    }

    private function archive(BaseConnection $db, bool $dryRun): bool
    {
        $clients = $this->targets($db);
        if ($clients === []) {
            CLI::write('  Nada que archivar.', 'green');
            return true;
        }
        $ids = array_map('intval', array_column($clients, 'id'));
        $users = $db->table('usuarios')->select('id, nombre, email')
            ->whereIn('cliente_id', $ids)->where('deleted_at', null)->get()->getResultArray();

        foreach ($clients as $c) {
            CLI::write('  cliente #' . $c['id'] . ' ' . $c['nombre_tercero'] . ' (' . $c['documento'] . ')');
        }
        foreach ($users as $u) {
            CLI::write('  usuario #' . $u['id'] . ' ' . $u['nombre'] . ' <' . $u['email'] . '>');
        }
        if ($dryRun) {
            CLI::write('  [dry-run] ' . count($clients) . ' cliente(s) y ' . count($users) . ' usuario(s) se archivarian.', 'yellow');
            return true;
        }

        $now = date('Y-m-d H:i:s');
        $db->transStart();
        if ($users !== []) {
            $db->table('usuarios')->whereIn('id', array_map('intval', array_column($users, 'id')))
                ->update(['activo' => 0, 'deleted_at' => $now, 'updated_at' => $now]);
        }
        $db->table('clientes')->whereIn('id', $ids)->update(['deleted_at' => $now, 'updated_at' => $now]);
        $db->transComplete();

        if (! $db->transStatus() || $this->targets($db) !== []) {
            return false;
        }
        CLI::write('  OK: ' . count($clients) . ' cliente(s) y ' . count($users) . ' usuario(s) archivados.', 'green');

        return true;
    }

    private function credentials(string $path): array
    {
        $values = [];
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            if (preg_match('/^(host|port|database|username|password)\s*=\s*(.+)$/', trim($line), $match)) {
                $values[$match[1]] = trim($match[2]);
            }
        }
        foreach (['host', 'port', 'database', 'username', 'password'] as $required) {
            if (($values[$required] ?? '') === '') {
                throw new \RuntimeException('Falta ' . $required . ' en el archivo de credenciales.');
            }
        }

        return $values;
    }
}
