<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\Config as DatabaseConfig;
use CodeIgniter\Database\MigrationRunner;
use Config\Migrations;

/**
 * Nivela LOCAL y PRODUCCION aplicando las migraciones del repositorio, en ese orden.
 * Produccion solo se toca si LOCAL termina sin migraciones pendientes.
 */
final class DbNivelar extends BaseCommand
{
    protected $group = 'Database';
    protected $name = 'db:nivelar';
    protected $description = 'Aplica migraciones pendientes primero en LOCAL y, solo si queda OK, en PRODUCCION por SSL.';
    protected $usage = 'db:nivelar <archivo-credenciales> production [--dry-run]';
    protected $arguments = [
        'archivo-credenciales' => 'Archivo con host, port, database, username y password de produccion.',
        'production' => 'Confirmacion literal requerida.',
    ];
    protected $options = ['--dry-run' => 'Solo lista lo pendiente en LOCAL y PRODUCCION, sin aplicar nada.'];

    public function run(array $params)
    {
        $path = $params[0] ?? '';
        if (($params[1] ?? '') !== 'production' || $path === '' || ! is_file($path)) {
            CLI::error('Uso: php spark db:nivelar <archivo-credenciales> production [--dry-run]');
            return EXIT_ERROR;
        }
        $dryRun = array_key_exists('dry-run', CLI::getOptions());

        // 1) LOCAL
        CLI::write('1/2 LOCAL', 'yellow');
        $local = db_connect();
        $localRunner = new MigrationRunner(config(Migrations::class));
        $expected = $this->expected($localRunner);
        $pending = $this->pending($local, $expected);
        $this->listPending('LOCAL', $pending);
        if (! $dryRun && $pending !== []) {
            if (! $localRunner->latest()) {
                CLI::error('LOCAL: el ejecutor de migraciones reporto un fallo. Produccion no se toco.');
                return EXIT_ERROR;
            }
            $local->resetDataCache();
            $pending = $this->pending($local, $expected);
        }
        if (! $dryRun && $pending !== []) {
            CLI::error('LOCAL quedo con migraciones pendientes. Produccion no se toco.');
            return EXIT_ERROR;
        }
        if (! $dryRun) {
            CLI::write('LOCAL OK: ' . count($expected) . ' migraciones registradas.', 'green');
        }

        // 2) PRODUCCION
        $credentials = $this->credentials($path);
        if (! str_ends_with($credentials['host'], '.ondigitalocean.com') || $credentials['database'] !== 'censo' || (int) $credentials['port'] !== 25060) {
            CLI::error('El destino no coincide con el host, base y puerto de produccion autorizados.');
            return EXIT_ERROR;
        }
        CLI::write('2/2 PRODUCCION por SSL: ' . $credentials['host'] . ':' . $credentials['port'] . '/' . $credentials['database'], 'yellow');
        $remoteConfig = [
            'DSN' => '', 'hostname' => $credentials['host'], 'username' => $credentials['username'],
            'password' => $credentials['password'], 'database' => $credentials['database'],
            'DBDriver' => 'MySQLi', 'DBPrefix' => '', 'pConnect' => false, 'DBDebug' => true,
            'charset' => 'utf8mb4', 'DBCollat' => 'utf8mb4_general_ci', 'swapPre' => '',
            'encrypt' => ['ssl_verify' => false], 'compress' => false, 'strictOn' => false,
            'failover' => [], 'port' => (int) $credentials['port'], 'numberNative' => false, 'foundRows' => false,
        ];
        $remote = DatabaseConfig::connect($remoteConfig, false);
        $remote->initialize();
        if (! $remote->tableExists('migrations')) {
            CLI::error('Produccion no contiene la tabla de migraciones. Operacion cancelada.');
            return EXIT_ERROR;
        }
        $remotePending = $this->pending($remote, $expected);
        $this->listPending('PRODUCCION', $remotePending);
        if ($dryRun) {
            CLI::write('Simulacion: no se aplico ningun cambio.', 'yellow');
            return EXIT_SUCCESS;
        }
        if ($remotePending === []) {
            CLI::write('PRODUCCION ya estaba nivelada; no se realizaron cambios.', 'green');
            return EXIT_SUCCESS;
        }

        $remoteRunner = new MigrationRunner(config(Migrations::class), $remoteConfig);
        if (! $remoteRunner->latest()) {
            CLI::error('PRODUCCION: el ejecutor de migraciones reporto un fallo.');
            return EXIT_ERROR;
        }
        $remote->resetDataCache();
        $remotePending = $this->pending($remote, $expected);
        if ($remotePending !== []) {
            $this->listPending('PRODUCCION (despues de aplicar)', $remotePending);
            CLI::error('PRODUCCION quedo con migraciones pendientes. Requiere revision.');
            return EXIT_ERROR;
        }
        CLI::write('PRODUCCION OK: nivelada con LOCAL (' . count($expected) . ' migraciones).', 'green');

        return EXIT_SUCCESS;
    }

    /** @return array<string, string> clave version|clase => etiqueta legible */
    private function expected(MigrationRunner $runner): array
    {
        $result = [];
        foreach ($runner->findMigrations() as $migration) {
            $result[$migration->version . '|' . ltrim($migration->class, '\\')] = $migration->version . ' ' . $migration->name;
        }
        ksort($result);

        return $result;
    }

    private function pending(BaseConnection $db, array $expected): array
    {
        if (! $db->tableExists('migrations')) {
            return $expected;
        }
        $applied = [];
        foreach ($db->table('migrations')->select('version, class')->get()->getResultArray() as $row) {
            $applied[$row['version'] . '|' . ltrim((string) $row['class'], '\\')] = true;
        }

        return array_diff_key($expected, $applied);
    }

    private function listPending(string $target, array $pending): void
    {
        if ($pending === []) {
            CLI::write($target . ': sin migraciones pendientes.', 'green');
            return;
        }
        CLI::write($target . ': ' . count($pending) . ' pendiente(s):', 'yellow');
        foreach ($pending as $label) {
            CLI::write('  - ' . $label);
        }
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
