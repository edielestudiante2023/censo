<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Config as DatabaseConfig;
use CodeIgniter\Database\MigrationRunner;

/** Console-only, additive release. Never logs credentials or holder records. */
final class PrivacyRelease extends BaseCommand
{
    private const VERSION = '2026-12-14-000001';
    protected $group = 'Database';
    protected $name = 'privacy:release';
    protected $description = 'Inspecciona o aplica exclusivamente la ampliacion compatible de evidencia del censo.';
    protected $usage = 'privacy:release inspect|local|production [credentials_file]';

    public function run(array $params)
    {
        try {
            $mode = $params[0] ?? 'inspect';
            if (! in_array($mode, ['inspect', 'local', 'production'], true)) {
                throw new \RuntimeException('Modo invalido.');
            }
            $local = db_connect();
            if (! in_array($local->hostname, ['localhost', '127.0.0.1', '::1'], true)) {
                throw new \RuntimeException('La conexion local debe ser de loopback.');
            }
            $this->inspect($local, 'LOCAL');
            if ($mode === 'local') {
                $this->apply($local, null, 'LOCAL');
                return EXIT_SUCCESS;
            }
            if (empty($params[1]) || ! is_file($params[1])) {
                throw new \RuntimeException('Falta archivo de credenciales.');
            }
            if ($mode === 'production' && ! $this->ready($local)) {
                throw new \RuntimeException('Primero debe terminar LOCAL OK.');
            }
            $values = [];
            foreach (file($params[1], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                if (preg_match('/^(host|port|database|username|password)\s*=\s*(.+)$/', trim($line), $m)) {
                    $values[$m[1]] = trim($m[2]);
                }
            }
            foreach (['host', 'port', 'database', 'username', 'password'] as $key) {
                if (empty($values[$key])) { throw new \RuntimeException('Credenciales incompletas.'); }
            }
            if (! str_ends_with($values['host'], '.ondigitalocean.com') || $values['database'] !== 'censo' || $values['port'] !== '25060') {
                throw new \RuntimeException('Destino no autorizado.');
            }
            $config = config('Database')->default;
            $config = array_replace($config, ['DSN' => '', 'hostname' => $values['host'], 'port' => (int) $values['port'],
                'database' => $values['database'], 'username' => $values['username'], 'password' => $values['password'],
                'DBDriver' => 'MySQLi', 'DBPrefix' => '', 'DBDebug' => false, 'encrypt' => ['ssl_verify' => false]]);
            $remote = DatabaseConfig::connect($config, false);
            $remote->initialize();
            $ssl = $remote->query("SHOW STATUS LIKE 'Ssl_cipher'")->getRowArray();
            if (empty($ssl['Value'])) { throw new \RuntimeException('Se requiere TLS activo.'); }
            $this->inspect($remote, 'PRODUCCION (TLS)');
            if ($mode === 'production') { $this->apply($remote, $config, 'PRODUCCION'); }
            return EXIT_SUCCESS;
        } catch (\Throwable $e) {
            // Connection exceptions can contain credentials; never print their message/trace.
            CLI::error('Operacion detenida (' . get_class($e) . '). Produccion no debe reintentarse sin comprobar el estado.');
            return EXIT_ERROR;
        }
    }

    private function ready($db): bool
    {
        foreach (['censos_poblacionales', 'censos_mascotas'] as $table) {
            foreach (['privacidad_evidencia_json', 'privacidad_evidencia_hash'] as $field) {
                if (! $db->fieldExists($field, $table)) { return false; }
            }
        }
        return $db->table('migrations')->where('version', self::VERSION)->countAllResults() === 1;
    }

    private function inspect($db, string $label): void
    {
        $counts = [];
        foreach (['censos_poblacionales', 'censos_mascotas', 'dp_solicitudes', 'dp_consentimientos', 'dp_documentos'] as $table) {
            $counts[$table] = $db->table($table)->countAllResults();
        }
        $counts['clientes_activos'] = $db->table('clientes')->where('activo', 1)->where('deleted_at', null)->countAllResults();
        $counts['clientes_con_politica_publicada'] = count($db->table('dp_documentos')->select('cliente_id')->distinct()->where('tipo', 'politica')->where('estado', 'publicado')->get()->getResultArray());
        $counts['politicas_publicadas_integras'] = 0;
        foreach ($db->table('dp_documentos')->select('contenido_html, hash_sha256')->where('tipo', 'politica')->where('estado', 'publicado')->get()->getResultArray() as $policy) {
            if (hash_equals((string) $policy['hash_sha256'], hash('sha256', $policy['contenido_html']))) {
                $counts['politicas_publicadas_integras']++;
            }
        }
        CLI::write($label . ': ' . json_encode($counts));
    }

    private function apply($db, ?array $config, string $label): void
    {
        if ($this->ready($db)) { CLI::write($label . ' ya aplicado. Sin cambios.'); return; }
        $runner = $config === null ? new MigrationRunner(config('Migrations')) : new MigrationRunner(config('Migrations'), $config);
        $applied = array_column($db->table('migrations')->select('version')->get()->getResultArray(), 'version');
        foreach ($runner->findMigrations() as $migration) {
            if (! in_array($migration->version, $applied, true) && $migration->version !== self::VERSION) {
                throw new \RuntimeException('Hay migraciones ajenas pendientes.');
            }
        }
        $snapshot = ['created_at' => date(DATE_ATOM), 'target' => $label, 'tables' => []];
        foreach (['censos_poblacionales', 'censos_mascotas'] as $table) {
            $snapshot['tables'][$table] = $db->query('SHOW CREATE TABLE ' . $table)->getRowArray();
        }
        $dir = WRITEPATH . 'uploads/privacy-release';
        if (! is_dir($dir) && ! mkdir($dir, 0700, true)) { throw new \RuntimeException('No se puede guardar el esquema previo.'); }
        $path = $dir . '/' . strtolower($label) . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.json';
        if (file_put_contents($path, json_encode($snapshot, JSON_PRETTY_PRINT), LOCK_EX) === false) {
            throw new \RuntimeException('No se pudo guardar el esquema previo.');
        }
        if (! $runner->latest()) { throw new \RuntimeException('La migracion no termino.'); }
        $db->resetDataCache();
        if (! $this->ready($db)) { throw new \RuntimeException('Fallo la verificacion posterior.'); }
        CLI::write($label . ' OK. Esquema previo guardado; no se actualizaron ni eliminaron registros existentes.');
        $this->inspect($db, $label);
    }
}
